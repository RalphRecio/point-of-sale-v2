import { StyleSheet, Text, View } from 'react-native';

import { peso } from '@/lib/format';
import { Button } from '@/ui/Button';
import { colors } from '@/ui/theme';

import type { Product } from './types';

type Props = { product: Product; expired: boolean; onAdd: (product: Product) => void };

export function ProductCard({ product, expired, onAdd }: Props) {
  return (
    <View style={styles.card}>
      <Text style={styles.name}>{product.name}</Text>
      <Text style={styles.muted}>{product.barcode}</Text>
      <Text style={styles.muted}>{product.description}</Text>
      <Text style={styles.price}>Price: {peso(Number(product.selling_price))}</Text>
      <Text style={[styles.line, product.actual_quantity <= 0 && styles.bad]}>Stock: {product.actual_quantity}</Text>
      <Text style={[styles.line, expired && styles.bad]}>
        Exp. Date: {product.expiration_date}{expired ? '  (Expired)' : ''}
      </Text>
      <Button title="Add to Cart" variant="gray" size="sm" onPress={() => onAdd(product)} style={styles.add} />
    </View>
  );
}

const styles = StyleSheet.create({
  card: { flex: 1, minWidth: 0, backgroundColor: colors.card, borderWidth: 1, borderColor: '#e5e7eb', borderRadius: 8, padding: 14, margin: 6 },
  name: { fontSize: 17, fontWeight: '700', color: colors.text },
  muted: { fontSize: 13, color: colors.muted },
  price: { fontSize: 15, fontWeight: '700', color: colors.text, marginTop: 2 },
  line: { fontSize: 14, color: colors.text },
  bad: { color: colors.danger, fontWeight: '700' },
  add: { alignSelf: 'flex-end', marginTop: 8 },
});
