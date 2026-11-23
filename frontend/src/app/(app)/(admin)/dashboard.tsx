import { useState, type ReactNode } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { peso } from '@/lib/format';
import { useRequest } from '@/lib/useRequest';
import { DataTable, type Column } from '@/ui/DataTable';
import { Screen } from '@/ui/Screen';
import { colors } from '@/ui/theme';

type Period = { total: number; count: number };
type Day = Period & { date: string };
type Named = Period & { name: string };
type Row = { id: number; name: string; actual_quantity: number; selling_price: string; expiration_date: string | null };
type Dashboard = {
  sales: { today: Period; yesterday: Period; week: Period; month: Period; year: Period };
  daily: Day[];
  today_by_payment: Named[];
  today_by_cashier: Named[];
  top_products: { name: string; quantity: number; total: number }[];
  attention: { expired_in_stock: number; out_of_stock: number; low_stock: number; sales_to_review: number };
  expiring_soon: Row[];
  low_stock: Row[];
};

type Tablet = { id: number; name: string; prefix: string; pending_sales: number; last_seen_at: string | null; is_active: boolean };

const STATS: { key: 'today' | 'week' | 'month' | 'year'; label: string; color: string }[] = [
  { key: 'today', label: "Today's Sales", color: colors.success },
  { key: 'week', label: 'This Week', color: '#2563eb' },
  { key: 'month', label: 'This Month', color: colors.warning },
  { key: 'year', label: 'This Year', color: '#dc2626' },
];

const PAYMENT_NAMES: Record<string, string> = { cash: 'Cash', gcash: 'GCash', maya: 'Maya' };

const sales = (count: number) => `${count} ${count === 1 ? 'sale' : 'sales'}`;

/** "2026-11-19" as a date in the tablet's own time zone. */
const parseDay = (date: string) => {
  const [year, month, day] = date.slice(0, 10).split('-').map(Number);
  return new Date(year, month - 1, day);
};
const longDay = (date: string) => parseDay(date).toLocaleDateString('en-PH', { weekday: 'short', month: 'short', day: 'numeric' });

const LOW_STOCK_COLUMNS: Column<Row>[] = [
  { title: 'Product Name', flex: 3, render: (row) => row.name },
  { title: 'Stock Quantity', render: (row) => <Text style={{ color: colors.warning, fontWeight: '700' }}>{row.actual_quantity}</Text> },
  { title: 'Selling Price', render: (row) => peso(Number(row.selling_price)) },
];

/** `sideBySide` panels share a row and wrap; the others take the full width. */
function Panel({ title, sideBySide, children }: { title: string; sideBySide?: boolean; children: ReactNode }) {
  return (
    <View style={[styles.panel, sideBySide && styles.sideBySide]}>
      <Text style={styles.panelTitle}>{title}</Text>
      {children}
    </View>
  );
}

/** A name on the left, the amount and a small note on the right. */
function Line({ name, value, note }: { name: string; value: string; note: string }) {
  return (
    <View style={styles.line}>
      <Text style={[styles.cellText, { flex: 1 }]} numberOfLines={2}>{name}</Text>
      <View style={{ alignItems: 'flex-end' }}>
        <Text style={styles.strong}>{value}</Text>
        <Text style={styles.note}>{note}</Text>
      </View>
    </View>
  );
}

/** One bar per day. Tap a bar to read that day's figures above the chart. */
function DailyChart({ days }: { days: Day[] }) {
  const [picked, setPicked] = useState<string | null>(null);
  const selected = days.find((day) => day.date === picked) ?? days[days.length - 1];
  const highest = Math.max(...days.map((day) => day.total), 1);

  return (
    <Panel title={`Sales per Day (Last ${days.length} Days)`}>
      <Text style={styles.chartCaption}>
        <Text style={styles.strong}>{longDay(selected.date)}</Text>: {peso(selected.total)} from {sales(selected.count)}
      </Text>
      <View style={styles.chart}>
        {days.map((day) => (
          <Pressable
            key={day.date}
            accessibilityRole="button"
            accessibilityLabel={`${longDay(day.date)}: ${peso(day.total)} from ${sales(day.count)}`}
            onPress={() => setPicked(day.date)}
            style={styles.barSlot}>
            <View
              style={[
                styles.bar,
                { height: day.total > 0 ? Math.max(3, (day.total / highest) * BAR_HEIGHT) : 0 },
                day.date === selected.date && { backgroundColor: colors.bar },
              ]}
            />
            <Text style={[styles.barLabel, day.date === selected.date && styles.barLabelOn]}>{parseDay(day.date).getDate()}</Text>
          </Pressable>
        ))}
      </View>
      <Text style={styles.note}>Tap a bar to see that day.</Text>
    </Panel>
  );
}

export default function DashboardScreen() {
  const { data, error, isLoading, reload } = useRequest<{ data: Dashboard }>('dashboard');
  const dashboard = data?.data;
  const { data: tablets } = useRequest<{ data: Tablet[] }>('devices');
  const waiting = (tablets?.data ?? []).reduce((sum, tablet) => sum + tablet.pending_sales, 0);

  const attention: { label: string; count: number; color: string }[] = dashboard
    ? [
        { label: 'Expired, still in stock', count: dashboard.attention.expired_in_stock, color: colors.danger },
        { label: 'Out of stock', count: dashboard.attention.out_of_stock, color: colors.danger },
        { label: 'Low stock (1 to 10 left)', count: dashboard.attention.low_stock, color: colors.warning },
        { label: 'Expiring in 30 days', count: dashboard.expiring_soon.length, color: colors.warning },
        { label: 'Sales to review', count: dashboard.attention.sales_to_review, color: colors.warning },
        { label: 'Sales waiting on tablets', count: waiting, color: colors.warning },
      ]
    : [];

  return (
    <Screen title="Dashboard">
      <DataTable
        columns={LOW_STOCK_COLUMNS}
        rows={dashboard?.low_stock ?? []}
        keyOf={(row) => row.id}
        isLoading={isLoading}
        error={error}
        onRetry={reload}
        header={
          dashboard ? (
            <View style={styles.header}>
              <View style={[styles.wrap, { justifyContent: 'center' }]}>
                {STATS.map((stat) => (
                  <View key={stat.key} style={styles.stat}>
                    <Text style={styles.statLabel}>{stat.label}</Text>
                    <Text style={[styles.statValue, { color: stat.color }]}>{peso(dashboard.sales[stat.key].total)}</Text>
                    <Text style={styles.note}>{sales(dashboard.sales[stat.key].count)}</Text>
                    {stat.key === 'today' ? <Text style={styles.note}>Yesterday: {peso(dashboard.sales.yesterday.total)}</Text> : null}
                  </View>
                ))}
              </View>

              <Panel title="Needs Attention">
                <View style={styles.wrap}>
                  {attention.map((item) => (
                    <View key={item.label} style={[styles.alert, { borderLeftColor: item.count > 0 ? item.color : colors.border }]}>
                      <Text style={[styles.alertCount, item.count === 0 && { color: colors.muted }]}>{item.count}</Text>
                      <Text style={styles.cellText}>{item.label}</Text>
                    </View>
                  ))}
                </View>
              </Panel>

              <DailyChart days={dashboard.daily} />

              <View style={styles.wrap}>
                <Panel title="Today by Payment Method" sideBySide>
                  {dashboard.today_by_payment.map((row) => (
                    <Line key={row.name} name={PAYMENT_NAMES[row.name] ?? row.name} value={peso(row.total)} note={sales(row.count)} />
                  ))}
                  {dashboard.today_by_payment.length === 0 ? <Text style={styles.none}>No sales yet today.</Text> : null}
                </Panel>
                <Panel title="Today by Cashier" sideBySide>
                  {dashboard.today_by_cashier.map((row) => (
                    <Line key={row.name} name={row.name} value={peso(row.total)} note={sales(row.count)} />
                  ))}
                  {dashboard.today_by_cashier.length === 0 ? <Text style={styles.none}>No sales yet today.</Text> : null}
                </Panel>
                <Panel title="Top Products This Month" sideBySide>
                  {dashboard.top_products.map((row, index) => (
                    <Line key={row.name} name={`${index + 1}. ${row.name}`} value={`${row.quantity} sold`} note={peso(row.total)} />
                  ))}
                  {dashboard.top_products.length === 0 ? <Text style={styles.none}>No sales yet this month.</Text> : null}
                </Panel>
              </View>

              {tablets && tablets.data.length > 0 ? (
                <View>
                  <Text style={styles.section}>Tablets</Text>
                  <View style={[styles.row, { backgroundColor: '#e5e7eb' }]}>
                    <Text style={[styles.cell, styles.bold]}>Tablet</Text>
                    <Text style={[styles.cell, styles.bold]}>Receipt prefix</Text>
                    <Text style={[styles.cell, styles.bold]}>Last seen</Text>
                    <Text style={[styles.cell, styles.bold]}>Sales waiting to sync</Text>
                  </View>
                  {tablets.data.map((tablet) => (
                    <View key={tablet.id} style={styles.row}>
                      <Text style={styles.cell}>{tablet.name}</Text>
                      <Text style={styles.cell}>{tablet.prefix}</Text>
                      <Text style={styles.cell}>{tablet.last_seen_at ? new Date(tablet.last_seen_at).toLocaleString() : 'Never'}</Text>
                      <Text style={[styles.cell, tablet.pending_sales > 0 && { color: colors.danger, fontWeight: '700' }]}>{tablet.pending_sales}</Text>
                    </View>
                  ))}
                </View>
              ) : null}

              <View>
                <Text style={[styles.section, { color: '#dc2626' }]}>Expiring Soon (Next 30 Days)</Text>
                <View style={[styles.row, styles.head]}>
                  <Text style={[styles.cell, styles.wide, styles.bold]}>Product Name</Text>
                  <Text style={[styles.cell, styles.bold]}>Expiration Date</Text>
                  <Text style={[styles.cell, styles.bold]}>Stock Quantity</Text>
                </View>
                {dashboard.expiring_soon.map((row) => (
                  <View key={row.id} style={styles.row}>
                    <Text style={[styles.cell, styles.wide]}>{row.name}</Text>
                    <Text style={[styles.cell, { color: colors.danger }]}>{row.expiration_date}</Text>
                    <Text style={styles.cell}>{row.actual_quantity}</Text>
                  </View>
                ))}
                {dashboard.expiring_soon.length === 0 ? <Text style={[styles.none, { textAlign: 'center' }]}>No products expiring soon.</Text> : null}
              </View>

              <Text style={[styles.section, { color: colors.warning }]}>Low Stock Products (Below 10)</Text>
            </View>
          ) : null
        }
      />
    </Screen>
  );
}

const BAR_HEIGHT = 120;
const line = '#e5e7eb';

const styles = StyleSheet.create({
  header: { backgroundColor: colors.card, gap: 14, paddingBottom: 8 },
  wrap: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  stat: { minWidth: 150, flexGrow: 1, flexBasis: 150, borderWidth: 1, borderColor: line, borderRadius: 8, padding: 16, alignItems: 'center' },
  statLabel: { fontSize: 16, fontWeight: '700', color: colors.text },
  statValue: { fontSize: 22, fontWeight: '800', marginTop: 6, marginBottom: 2 },
  note: { fontSize: 13, color: colors.muted },
  strong: { fontSize: 14, fontWeight: '700', color: colors.text },
  cellText: { fontSize: 14, color: colors.text },
  panel: { borderWidth: 1, borderColor: line, borderRadius: 8, padding: 14 },
  sideBySide: { minWidth: 260, flexGrow: 1, flexBasis: 260 },
  panelTitle: { fontSize: 16, fontWeight: '700', color: colors.text, marginBottom: 8 },
  line: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 8, borderTopWidth: 1, borderTopColor: line },
  alert: { minWidth: 150, flexGrow: 1, flexBasis: 150, borderLeftWidth: 4, backgroundColor: colors.inputBg, borderRadius: 6, paddingVertical: 8, paddingHorizontal: 12 },
  alertCount: { fontSize: 22, fontWeight: '800', color: colors.text },
  chartCaption: { fontSize: 14, color: colors.text, marginBottom: 10 },
  chart: { flexDirection: 'row', alignItems: 'flex-end', gap: 2, height: BAR_HEIGHT + 22, marginBottom: 6 },
  barSlot: { flex: 1, height: '100%', justifyContent: 'flex-end', alignItems: 'center' },
  // days other than the selected one wear a lighter step of the same indigo
  bar: { width: '100%', maxWidth: 36, backgroundColor: '#a5b4fc', borderTopLeftRadius: 4, borderTopRightRadius: 4 },
  barLabel: { alignSelf: 'stretch', textAlign: 'center', fontSize: 11, color: colors.muted, height: 20, lineHeight: 20, borderTopWidth: 1, borderTopColor: line },
  barLabelOn: { color: colors.text, fontWeight: '700' },
  row: { flexDirection: 'row', paddingVertical: 8, paddingHorizontal: 10, borderBottomWidth: 1, borderBottomColor: line },
  section: { fontSize: 18, fontWeight: '700', marginBottom: 8, color: colors.text },
  head: { backgroundColor: '#fee2e2' },
  cell: { flex: 1, fontSize: 14, color: colors.text },
  wide: { flex: 3 },
  bold: { fontWeight: '700' },
  none: { paddingVertical: 10, color: colors.muted, fontSize: 14 },
});
