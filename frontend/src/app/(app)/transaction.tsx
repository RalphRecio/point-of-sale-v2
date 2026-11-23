import { useEffect, useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { useSyncStatus } from '@/features/offline/status';
import { listQueue, type QueuedSale } from '@/features/offline/sync';
import { printReceipt } from '@/features/pos/receipt';
import type { PaymentMethod, Sale } from '@/features/pos/types';
import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { downloadFile } from '@/lib/download';
import { money, peso } from '@/lib/format';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { DataTable, type Column } from '@/ui/DataTable';
import { Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { colors } from '@/ui/theme';
import { useToast } from '@/ui/Toast';
import { useLayout } from '@/ui/useLayout';

type Filters = { search: string; invoice_number: string; date_from: string; date_to: string; payment_method: '' | PaymentMethod };
type Page = { data: Sale[]; meta: { current_page: number; last_page: number; total: number; total_sales: number } };

const NO_FILTERS: Filters = { search: '', invoice_number: '', date_from: '', date_to: '', payment_method: '' };
const METHODS: Filters['payment_method'][] = ['', 'cash', 'gcash', 'maya'];

export default function TransactionScreen() {
  const toast = useToast();
  const { isPhone } = useLayout();
  const { user } = useAuth();

  const [draft, setDraft] = useState<Filters>(NO_FILTERS);
  const [filters, setFilters] = useState<Filters>(NO_FILTERS);
  const [pageNumber, setPageNumber] = useState(1);
  const [attempt, setAttempt] = useState(0);
  const [result, setResult] = useState<{ key: string; page: Page | null; error: string }>({ key: '', page: null, error: '' });
  const [showFilters, setShowFilters] = useState(false);
  const [viewing, setViewing] = useState<Sale | null>(null);
  const [waiting, setWaiting] = useState<QueuedSale[]>([]);
  const { pending, version } = useSyncStatus();

  // Sales made with no connection live on this tablet until they sync; they can still be reprinted.
  useEffect(() => {
    void listQueue().then(setWaiting);
  }, [pending, version]);

  // Loading is derived: the last answer we hold is for a different request than the one on screen.
  const requestKey = JSON.stringify([filters, pageNumber, attempt, version]);
  const isLoading = result.key !== requestKey;
  const { page, error } = result;

  useEffect(() => {
    let cancelled = false;
    api<Page>('sales', { query: { ...filters, page: pageNumber } })
      .then((next) => !cancelled && setResult({ key: requestKey, page: next, error: '' }))
      .catch((e) => !cancelled && setResult({ key: requestKey, page: null, error: errorMessage(e) }));
    return () => {
      cancelled = true;
    };
    // requestKey already covers filters, pageNumber and attempt; version reloads after a sync
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [requestKey]);

  const apply = (next: Filters) => {
    setDraft(next);
    setFilters(next);
    setPageNumber(1);
  };

  const loadSale = async (id: number) => (await api<{ data: Sale }>(`sales/${id}`)).data;

  const viewItems = (id: number) => loadSale(id).then(setViewing).catch((e) => toast(errorMessage(e), 'error'));

  const print = (id: number) => loadSale(id).then(printReceipt).catch((e) => toast(errorMessage(e), 'error'));

  const columns: Column<Sale>[] = [
    { title: 'Id', flex: 0.6, render: (sale) => sale.id },
    {
      title: 'Invoice No.', flex: 1.4, render: (sale) => (
        <View>
          <Text style={styles.cellText}>{sale.invoice_number}</Text>
          {sale.review_note ? <Text style={styles.review}>Review: {sale.review_note}</Text> : null}
        </View>
      ),
    },
    { title: 'Sub Total', render: (sale) => money(sale.total_amount) },
    { title: 'Cash', render: (sale) => money(sale.amount_paid) },
    { title: 'Payment Method', render: (sale) => sale.payment_method },
    { title: 'Sale Date', flex: 1.6, render: (sale) => sale.sale_date },
    {
      title: 'Action', flex: 2, render: (sale) => (
        <View style={styles.actions}>
          <Button title="View items" size="sm" onPress={() => void viewItems(sale.id)} />
          <Button title="Print Receipt" variant="gray" size="sm" onPress={() => void print(sale.id)} />
        </View>
      ),
    },
  ];

  return (
    <View style={[styles.page, isPhone && { padding: 4 }]}>
      <View style={styles.card}>
        <Text style={styles.title}>Transaction</Text>

        <View style={styles.toolbar}>
          <View style={styles.actions}>
            <Button title="Filter" variant="outline" size="sm" onPress={() => setShowFilters((open) => !open)} />
            {user?.role === 'admin' ? (
              <Button title="Export" variant="outline" size="sm"
                onPress={() => void downloadFile('sales/export', 'transactions.xlsx').catch((e) => toast(errorMessage(e), 'error'))} />
            ) : null}
          </View>
          <Field placeholder="Search invoice or customer" value={draft.search} onChangeText={(search) => setDraft({ ...draft, search })}
            onSubmitEditing={() => apply(draft)} containerStyle={{ flexGrow: 1, flexBasis: 200, maxWidth: 320 }} />
        </View>

        {showFilters ? (
          <View style={styles.filters}>
            <Field label="Invoice No." value={draft.invoice_number} onChangeText={(invoice_number) => setDraft({ ...draft, invoice_number })} containerStyle={styles.filter} />
            <Field label="Date from" placeholder="YYYY-MM-DD" value={draft.date_from} onChangeText={(date_from) => setDraft({ ...draft, date_from })} containerStyle={styles.filter} />
            <Field label="Date to" placeholder="YYYY-MM-DD" value={draft.date_to} onChangeText={(date_to) => setDraft({ ...draft, date_to })} containerStyle={styles.filter} />
            <Choice
              label="Payment Method"
              value={draft.payment_method}
              options={METHODS.map((value) => ({ value, label: value ? value[0]!.toUpperCase() + value.slice(1) : 'All' }))}
              onChange={(payment_method) => setDraft({ ...draft, payment_method })}
            />
            <Button title="Apply" onPress={() => apply(draft)} />
            <Button title="Reset" variant="outline" onPress={() => apply(NO_FILTERS)} />
          </View>
        ) : null}

        {waiting.length > 0 ? (
          <View style={styles.waiting}>
            <Text style={styles.waitingTitle}>Waiting to sync ({waiting.length}): saved on this tablet, not yet on the server</Text>
            {waiting.map(({ payload, receipt }) => (
              <View key={payload.uuid} style={styles.waitingRow}>
                <Text style={styles.cell}>{payload.invoice_number}</Text>
                <Text style={styles.cell}>{money(payload.total)}</Text>
                <Text style={[styles.cell, styles.wide]}>{payload.sold_at}</Text>
                <Button title="Print Receipt" variant="gray" size="sm" onPress={() => void printReceipt(receipt)} />
              </View>
            ))}
          </View>
        ) : null}

        <Text style={styles.label}>Total Sales</Text>
        <Text style={styles.total}>{peso(page?.meta.total_sales ?? 0)}</Text>

        <DataTable
          columns={columns}
          rows={page?.data ?? []}
          keyOf={(sale) => sale.id}
          isLoading={isLoading}
          error={error}
          onRetry={() => setAttempt(attempt + 1)}
          emptyText="No matching records found"
          minWidth={820}
        />

        <View style={styles.pager}>
          <Text style={styles.muted}>
            {page ? `Page ${page.meta.current_page} of ${page.meta.last_page} (${page.meta.total} entries)` : ''}
          </Text>
          <View style={styles.actions}>
            <Button title="Previous" variant="outline" size="sm" disabled={isLoading || pageNumber <= 1} onPress={() => setPageNumber(pageNumber - 1)} />
            <Button title="Next" variant="outline" size="sm" disabled={isLoading || !page || pageNumber >= page.meta.last_page} onPress={() => setPageNumber(pageNumber + 1)} />
          </View>
        </View>
      </View>

      <Dialog visible={viewing !== null} title={`Invoice ${viewing?.invoice_number ?? ''}`} onClose={() => setViewing(null)} width={640}>
        <View style={[styles.row, styles.head]}>
          <Text style={[styles.cell, styles.wide, styles.headText]}>Product</Text>
          <Text style={[styles.cell, styles.headText]}>Quantity</Text>
          <Text style={[styles.cell, styles.headText]}>Price</Text>
          <Text style={[styles.cell, styles.headText]}>Sub Total</Text>
        </View>
        {(viewing?.items ?? []).map((item) => (
          <View key={item.product_id} style={styles.row}>
            <Text style={[styles.cell, styles.wide]}>{item.name}</Text>
            <Text style={styles.cell}>{item.quantity}</Text>
            <Text style={styles.cell}>{money(item.price)}</Text>
            <Text style={styles.cell}>{money(item.subtotal)}</Text>
          </View>
        ))}
        {viewing && viewing.items?.length === 0 ? <Text style={styles.empty}>This sale has no items on record.</Text> : null}
        <View style={dialogStyles.actions}>
          <Button title="Close" onPress={() => setViewing(null)} />
        </View>
      </Dialog>
    </View>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, padding: 10 },
  card: { flex: 1, backgroundColor: colors.card, borderRadius: 10, padding: 14 },
  title: { fontSize: 16, fontWeight: '700', color: colors.text, marginBottom: 10 },
  toolbar: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, alignItems: 'center', justifyContent: 'space-between', marginBottom: 10 },
  filters: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, alignItems: 'flex-end', marginBottom: 12 },
  filter: { width: 170 },
  label: { fontSize: 14, fontWeight: '500', color: colors.text, marginBottom: 6 },
  total: { fontSize: 18, fontWeight: '700', color: colors.text, marginBottom: 10 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10, paddingHorizontal: 10, borderBottomWidth: 1, borderBottomColor: '#e5e7eb' },
  head: { backgroundColor: '#e5e7eb' },
  headText: { fontWeight: '700' },
  cell: { flex: 1, fontSize: 14, color: colors.text },
  cellText: { fontSize: 14, color: colors.text },
  review: { fontSize: 12, color: colors.danger, marginTop: 2 },
  waiting: { borderWidth: 1, borderColor: colors.warning, borderRadius: 8, padding: 10, marginBottom: 12, backgroundColor: '#fffbeb' },
  waitingTitle: { fontSize: 14, fontWeight: '700', color: colors.warning, marginBottom: 6 },
  waitingRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 4 },
  wide: { flex: 2 },
  actions: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  empty: { textAlign: 'center', padding: 20, color: colors.muted },
  muted: { fontSize: 13, color: colors.muted },
  pager: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, justifyContent: 'space-between', alignItems: 'center', paddingTop: 10 },
});
