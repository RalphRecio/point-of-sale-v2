import { useState } from 'react';
import { FlatList, StyleSheet, Text, View } from 'react-native';

import { money } from '@/lib/format';
import { Button } from '@/ui/Button';
import { Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { colors } from '@/ui/theme';

import { matchesSearch } from './cart';
import type { Product } from './types';

type Props = { visible: boolean; products: Product[]; onAdd: (product: Product) => void; onClose: () => void };

/** The "Find" dialog: search by name or barcode, then add a row to the cart. */
export function FinderDialog({ visible, products, onAdd, onClose }: Props) {
  const [text, setText] = useState('');
  const [search, setSearch] = useState<string | null>(null);

  const results = search === null ? [] : products.filter((product) => matchesSearch(product, search));

  return (
    <Dialog visible={visible} title="Find Product" onClose={onClose} width={720} scroll={false}>
      <View style={styles.searchRow}>
        <Field placeholder="Search product" value={text} onChangeText={setText} onSubmitEditing={() => setSearch(text)} containerStyle={{ flex: 1 }} autoFocus />
        <Button title="Search" variant="gray" onPress={() => setSearch(text)} />
      </View>
      <View style={[styles.row, styles.head]}>
        <Text style={[styles.cell, styles.wide, styles.headText]}>Product</Text>
        <Text style={[styles.cell, styles.headText]}>Remaining</Text>
        <Text style={[styles.cell, styles.headText]}>Price</Text>
        <Text style={[styles.cell, styles.headText]}>Exp. Date</Text>
        <Text style={[styles.cell, styles.headText]}>Action</Text>
      </View>
      <FlatList
        style={styles.list}
        data={results}
        keyExtractor={(product) => String(product.id)}
        ListEmptyComponent={<Text style={styles.empty}>{search === null ? 'Type a name or barcode, then Search.' : 'No data available in table'}</Text>}
        renderItem={({ item }) => (
          <View style={styles.row}>
            <Text style={[styles.cell, styles.wide]}>{item.name}</Text>
            <Text style={styles.cell}>{item.actual_quantity}</Text>
            <Text style={styles.cell}>{money(Number(item.selling_price))}</Text>
            <Text style={styles.cell}>{item.expiration_date}</Text>
            <View style={styles.cell}>
              <Button title="Add" variant="danger" size="sm" onPress={() => onAdd(item)} style={{ alignSelf: 'flex-start' }} />
            </View>
          </View>
        )}
      />
      <View style={dialogStyles.actions}>
        <Button title="Close" onPress={onClose} />
      </View>
    </Dialog>
  );
}

const styles = StyleSheet.create({
  searchRow: { flexDirection: 'row', gap: 8, alignItems: 'flex-end', marginBottom: 12 },
  list: { maxHeight: 320, flexShrink: 1 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 8, paddingHorizontal: 8, borderBottomWidth: 1, borderBottomColor: '#e5e7eb' },
  head: { backgroundColor: '#e5e7eb' },
  headText: { fontWeight: '700' },
  cell: { flex: 1, fontSize: 14, color: colors.text },
  wide: { flex: 2 },
  empty: { textAlign: 'center', padding: 16, color: colors.muted },
});
