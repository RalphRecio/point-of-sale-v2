import { useState } from 'react';
import { ScrollView, StyleSheet, Text, View } from 'react-native';

import { useRequest } from '@/lib/useRequest';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { DataTable, type Column } from '@/ui/DataTable';
import { Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { Screen, screenStyles } from '@/ui/Screen';
import { colors } from '@/ui/theme';

type Value = string | number | boolean | null;
type Details = Record<string, unknown>;

export type AuditEntry = {
  id: number;
  user_id: number | null;
  user_name: string | null;
  action: string;
  subject_type: string | null;
  subject_id: number | null;
  description: string;
  details: Details | null;
  ip_address: string | null;
  device: string | null;
  created_at: string;
};

type Page = { data: AuditEntry[]; meta: { current_page: number; last_page: number; total: number } };
type Type = '' | 'login' | 'logout' | 'product' | 'stock' | 'category' | 'user' | 'sale' | 'device';
type Filters = { search: string; type: Type; date_from: string; date_to: string };

const NO_FILTERS: Filters = { search: '', type: '', date_from: '', date_to: '' };

const TYPES: { value: Type; label: string }[] = [
  { value: '', label: 'All' },
  { value: 'login', label: 'Login' },
  { value: 'product', label: 'Products' },
  { value: 'stock', label: 'Stock' },
  { value: 'user', label: 'Users' },
  { value: 'category', label: 'Category' },
  { value: 'sale', label: 'Sales' },
];

/** Plain-language name for each action, and the badge color for what kind of change it was. */
const ACTIONS: Record<string, { label: string; color: string }> = {
  login: { label: 'Login', color: '#16a34a' },
  'login.failed': { label: 'Failed login', color: '#dc2626' },
  logout: { label: 'Logout', color: '#6b7280' },
  'product.created': { label: 'Added product', color: '#2563eb' },
  'product.updated': { label: 'Edited product', color: '#d97706' },
  'product.deleted': { label: 'Deleted product', color: '#dc2626' },
  'stock.restock': { label: 'Restock', color: '#2563eb' },
  'stock.return': { label: 'Stock return', color: '#d97706' },
  'category.created': { label: 'Added category', color: '#2563eb' },
  'category.updated': { label: 'Edited category', color: '#d97706' },
  'category.deleted': { label: 'Deleted category', color: '#dc2626' },
  'user.created': { label: 'Added user', color: '#2563eb' },
  'user.updated': { label: 'Edited user', color: '#d97706' },
  'user.deleted': { label: 'Deleted user', color: '#dc2626' },
  'sale.created': { label: 'Sale', color: '#7c3aed' },
  'sale.synced': { label: 'Offline sale', color: '#7c3aed' },
  'device.registered': { label: 'Tablet registered', color: '#0891b2' },
};

const actionOf = (action: string) => ACTIONS[action] ?? { label: action, color: '#6b7280' };

const show = (value: unknown): string => {
  if (value === null || value === undefined || value === '') return '(empty)';
  if (typeof value === 'object') return JSON.stringify(value);
  return String(value);
};

/** An edit's details are field: [old, new]. Anything else (a new record, a sale) is shown as field: value. */
const isChange = (value: unknown): value is [Value, Value] => Array.isArray(value) && value.length === 2 && value.every((v) => v === null || typeof v !== 'object');

const fieldName = (field: string) => field.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase());

export default function AuditScreen() {
  const [draft, setDraft] = useState<Filters>(NO_FILTERS);
  const [filters, setFilters] = useState<Filters>(NO_FILTERS);
  const [pageNumber, setPageNumber] = useState(1);
  const [showFilters, setShowFilters] = useState(false);
  const [viewing, setViewing] = useState<AuditEntry | null>(null);

  const { data: page, error, isLoading, reload } = useRequest<Page>('audit-logs', { ...filters, page: pageNumber });

  const apply = (next: Filters) => {
    setDraft(next);
    setFilters(next);
    setPageNumber(1);
  };

  const columns: Column<AuditEntry>[] = [
    { title: 'Date & Time', flex: 1.3, render: (row) => row.created_at },
    { title: 'User', flex: 1.1, render: (row) => row.user_name ?? 'Unknown' },
    {
      title: 'Action', flex: 1.2, render: (row) => {
        const { label, color } = actionOf(row.action);
        return (
          <View style={[styles.badge, { backgroundColor: color }]}>
            <Text style={styles.badgeText}>{label}</Text>
          </View>
        );
      },
    },
    { title: 'Description', flex: 3, render: (row) => row.description },
    { title: 'Device', flex: 1.2, render: (row) => <Text style={styles.small} numberOfLines={2}>{row.device ?? ''}</Text> },
    {
      title: 'Details', flex: 0.8, render: (row) => (row.details ? <Button title="View" size="sm" onPress={() => setViewing(row)} /> : ''),
    },
  ];

  const details = viewing?.details ?? {};
  const isEdit = Object.values(details).length > 0 && Object.values(details).every(isChange) && !viewing?.action.endsWith('.created');

  return (
    <Screen
      title="Audit Trail"
      actions={<Button title="Refresh" variant="outline" size="sm" onPress={reload} />}
    >
      <View style={styles.toolbar}>
        <Button title="Filter" variant="outline" size="sm" onPress={() => setShowFilters((open) => !open)} />
        <Field placeholder="Search user or description" value={draft.search} onChangeText={(search) => setDraft({ ...draft, search })}
          onSubmitEditing={() => apply(draft)} containerStyle={{ flexGrow: 1, flexBasis: 200, maxWidth: 320 }} />
      </View>

      <View style={styles.types}>
        <Choice value={filters.type} options={TYPES} onChange={(type) => apply({ ...draft, type })} />
      </View>

      {showFilters ? (
        <View style={styles.filters}>
          <Field label="Date from" placeholder="YYYY-MM-DD" value={draft.date_from} onChangeText={(date_from) => setDraft({ ...draft, date_from })} containerStyle={styles.filter} />
          <Field label="Date to" placeholder="YYYY-MM-DD" value={draft.date_to} onChangeText={(date_to) => setDraft({ ...draft, date_to })} containerStyle={styles.filter} />
          <Button title="Apply" onPress={() => apply(draft)} />
          <Button title="Reset" variant="outline" onPress={() => apply(NO_FILTERS)} />
        </View>
      ) : null}

      <DataTable
        columns={columns}
        rows={page?.data ?? []}
        keyOf={(row) => row.id}
        isLoading={isLoading}
        error={error}
        onRetry={reload}
        emptyText="No activity recorded yet"
        minWidth={980}
      />

      <View style={screenStyles.pager}>
        <Text style={screenStyles.muted}>
          {page ? `Page ${page.meta.current_page} of ${page.meta.last_page} (${page.meta.total} entries)` : ''}
        </Text>
        <View style={screenStyles.rowActions}>
          <Button title="Previous" variant="outline" size="sm" disabled={isLoading || pageNumber <= 1} onPress={() => setPageNumber(pageNumber - 1)} />
          <Button title="Next" variant="outline" size="sm" disabled={isLoading || !page || pageNumber >= page.meta.last_page} onPress={() => setPageNumber(pageNumber + 1)} />
        </View>
      </View>

      <Dialog visible={viewing !== null} title={viewing ? actionOf(viewing.action).label : ''} onClose={() => setViewing(null)} width={620}>
        {viewing ? (
          <View>
            <Text style={styles.meta}>{viewing.created_at} · {viewing.user_name ?? 'Unknown'}{viewing.ip_address ? ` · ${viewing.ip_address}` : ''}</Text>
            <Text style={styles.description}>{viewing.description}</Text>

            <ScrollView style={styles.detailList}>
              <View style={[styles.detailRow, styles.detailHead]}>
                <Text style={[styles.field, styles.headText]}>Field</Text>
                {isEdit ? (
                  <>
                    <Text style={[styles.value, styles.headText]}>Before</Text>
                    <Text style={[styles.value, styles.headText]}>After</Text>
                  </>
                ) : (
                  <Text style={[styles.value, styles.headText]}>Value</Text>
                )}
              </View>
              {Object.entries(details).map(([field, value]) => (
                <View key={field} style={styles.detailRow}>
                  <Text style={styles.field}>{fieldName(field)}</Text>
                  {isEdit && isChange(value) ? (
                    <>
                      <Text style={[styles.value, styles.old]}>{show(value[0])}</Text>
                      <Text style={[styles.value, styles.new]}>{show(value[1])}</Text>
                    </>
                  ) : (
                    <Text style={styles.value}>{show(value)}</Text>
                  )}
                </View>
              ))}
            </ScrollView>

            <View style={dialogStyles.actions}>
              <Button title="Close" onPress={() => setViewing(null)} />
            </View>
          </View>
        ) : null}
      </Dialog>
    </Screen>
  );
}

const styles = StyleSheet.create({
  toolbar: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, alignItems: 'center', marginBottom: 10 },
  types: { marginBottom: 10 },
  filters: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, alignItems: 'flex-end', marginBottom: 12 },
  filter: { width: 170 },
  badge: { alignSelf: 'flex-start', borderRadius: 10, paddingHorizontal: 8, paddingVertical: 3 },
  badgeText: { color: '#fff', fontSize: 12, fontWeight: '700' },
  small: { fontSize: 12, color: colors.muted },
  meta: { fontSize: 13, color: colors.muted, marginBottom: 6 },
  description: { fontSize: 15, color: colors.text, marginBottom: 12 },
  detailList: { maxHeight: 360, borderWidth: 1, borderColor: '#e5e7eb', borderRadius: 6 },
  detailRow: { flexDirection: 'row', paddingVertical: 8, paddingHorizontal: 10, borderBottomWidth: 1, borderBottomColor: '#e5e7eb', gap: 8 },
  detailHead: { backgroundColor: '#e5e7eb' },
  headText: { fontWeight: '700' },
  field: { flex: 1, fontSize: 14, color: colors.text },
  value: { flex: 1.5, fontSize: 14, color: colors.text },
  old: { color: colors.danger, textDecorationLine: 'line-through' },
  new: { color: '#16a34a', fontWeight: '600' },
});
