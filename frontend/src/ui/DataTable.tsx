import { type ReactNode } from 'react';
import { ActivityIndicator, FlatList, ScrollView, StyleSheet, Text, View } from 'react-native';

import { Button } from './Button';
import { colors } from './theme';

export type Column<T> = { title: string; flex?: number; render: (row: T) => ReactNode };

type Props<T> = {
  columns: Column<T>[];
  rows: T[];
  keyOf: (row: T) => string | number;
  isLoading?: boolean;
  error?: string;
  onRetry?: () => void;
  emptyText?: string;
  /** Shown above the heading row and scrolls away with the rows. */
  header?: ReactNode;
  /** The table never gets narrower than this; on a smaller screen it scrolls sideways instead of squashing. */
  minWidth?: number;
};

/** The one table used by every list screen: heading row, rows, and the loading, error and empty states. */
export function DataTable<T>({ columns, rows, keyOf, isLoading, error, onRetry, emptyText = 'No data available in table', header, minWidth = 0 }: Props<T>) {
  const cell = (column: Column<T>, content: ReactNode, isHead = false) => (
    <View key={column.title} style={{ flex: column.flex ?? 1, paddingRight: 8 }}>
      {typeof content === 'string' || typeof content === 'number' || content == null ? (
        <Text style={[styles.text, isHead && styles.headText]}>{content}</Text>
      ) : (
        content
      )}
    </View>
  );

  const list = (
    <FlatList
      style={{ minWidth, flex: 1 }}
      data={error ? [] : rows}
      keyExtractor={(row) => String(keyOf(row))}
      ListHeaderComponent={
        <View>
          {header}
          <View style={[styles.row, styles.head]}>{columns.map((column) => cell(column, column.title, true))}</View>
        </View>
      }
      ListEmptyComponent={
        isLoading ? (
          <ActivityIndicator color={colors.bar} style={{ margin: 24 }} />
        ) : error ? (
          <View style={styles.state}>
            <Text style={styles.stateText}>{error}</Text>
            {onRetry ? <Button title="Try again" onPress={onRetry} /> : null}
          </View>
        ) : (
          <Text style={styles.empty}>{emptyText}</Text>
        )
      }
      renderItem={({ item }) => <View style={styles.row}>{columns.map((column) => cell(column, column.render(item)))}</View>}
    />
  );

  // A table with few columns just fits the screen; only a wide one needs to scroll sideways.
  return minWidth > 0 ? (
    <ScrollView horizontal style={styles.sideways} contentContainerStyle={{ minWidth, flexGrow: 1 }}>
      {list}
    </ScrollView>
  ) : (
    list
  );
}

const styles = StyleSheet.create({
  sideways: { flex: 1 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10, paddingHorizontal: 10, borderBottomWidth: 1, borderBottomColor: '#e5e7eb', backgroundColor: colors.card },
  head: { backgroundColor: '#e5e7eb' },
  text: { fontSize: 14, color: colors.text },
  headText: { fontWeight: '700' },
  empty: { textAlign: 'center', padding: 20, color: colors.muted },
  state: { alignItems: 'center', gap: 12, padding: 30 },
  stateText: { fontSize: 16, color: colors.text, textAlign: 'center' },
});
