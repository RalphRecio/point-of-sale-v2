import { useEffect, useState } from 'react';
import { ActivityIndicator, FlatList, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';


import { newUuid, takeInvoiceNumber } from '@/features/offline/device';
import { useSyncStatus } from '@/features/offline/status';
import { loadCatalog, recordSale, saveCatalog, syncNow } from '@/features/offline/sync';
import { addLine, findByBarcode, isExpired, lineTotal, matchesSearch, setQuantity, stockWarning, totals, type CartLine } from '@/features/pos/cart';
import { FinderDialog } from '@/features/pos/FinderDialog';
import { ProductCard } from '@/features/pos/ProductCard';
import { printReceipt } from '@/features/pos/receipt';
import type { PaymentMethod, Product, Sale } from '@/features/pos/types';
import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { money, nowString, today } from '@/lib/format';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { ConfirmDialog } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { colors } from '@/ui/theme';
import { useToast } from '@/ui/Toast';
import { useLayout } from '@/ui/useLayout';

const METHODS: { value: PaymentMethod; label: string }[] = [
  { value: 'cash', label: 'Cash' },
  { value: 'gcash', label: 'Gcash' },
  { value: 'maya', label: 'Maya' },
];

export default function PosScreen() {
  const toast = useToast();
  const { width, isNarrow, isPhone } = useLayout();
  // On a narrow screen only one panel fits, so the cashier switches between them.
  const [panel, setPanel] = useState<'cart' | 'products'>('cart');
  const { user } = useAuth();
  // A registered tablet sells from its own copy of the products, so it keeps working with no connection.
  const { isRegistered, version } = useSyncStatus();

  const [products, setProducts] = useState<Product[]>([]);
  const [loadError, setLoadError] = useState('');
  const [isLoading, setIsLoading] = useState(true);

  const [lines, setLines] = useState<CartLine[]>([]);
  const [barcode, setBarcode] = useState('');
  const [search, setSearch] = useState('');
  const [customer, setCustomer] = useState('');
  const [method, setMethod] = useState<PaymentMethod>('cash');
  // What the cashier typed, and for which total. A new total discards it (the box follows the total again).
  const [typedPayment, setTypedPayment] = useState({ forTotal: 0, text: '' });
  const [discount, setDiscount] = useState('');

  const [finderOpen, setFinderOpen] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [expiredToAdd, setExpiredToAdd] = useState<Product | null>(null);
  const [isSaving, setIsSaving] = useState(false);

  const { grandTotal } = totals(lines, Number(discount), 0);
  const payment = typedPayment.forTotal === grandTotal ? typedPayment.text : grandTotal > 0 ? grandTotal.toFixed(2) : '';
  const setPayment = (text: string) => setTypedPayment({ forTotal: grandTotal, text });
  const { change } = totals(lines, Number(discount), Number(payment));
  const todayDate = today();

  const loadProducts = () =>
    (isRegistered
      ? loadCatalog().then((saved) => {
          if (!saved) throw new Error('The products are not on this tablet yet. Connect to the server once.');
          return saved;
        })
      : api<{ data: Product[] }>('products/catalog').then((result) => result.data)
    )
      .then((list) => {
        setProducts(list);
        setLoadError('');
      })
      .catch((e) => setLoadError(errorMessage(e)))
      .finally(() => setIsLoading(false));

  useEffect(() => {
    void loadProducts(); // when the till opens, and again after each sync
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isRegistered, version]);

  const putInCart = (product: Product) =>
    setLines((current) => addLine(current, { id: product.id, name: product.name, price: Number(product.selling_price) }));

  /** Every way of adding a product goes through here, so the checks are the same everywhere. */
  const addProduct = (product: Product, warning?: string | null) => {
    if (product.actual_quantity <= 0) {
      toast('Product is out of stock!', 'error');
      return;
    }
    if (isExpired(product.expiration_date, todayDate)) {
      setExpiredToAdd(product); // warn only: the cashier decides
      return;
    }
    putInCart(product);
    if (warning) toast(warning, 'warning');
    else if (isNarrow && panel === 'products') toast(`${product.name} added to cart`);
  };

  // Scanning looks in the list already on screen: instant, and the same online or offline.
  const scan = () => {
    if (!barcode.trim()) {
      toast('Please enter a barcode.', 'warning');
      return;
    }
    const { product, error } = findByBarcode(products, barcode, todayDate);
    setBarcode('');
    if (product) {
      addProduct(product, stockWarning(product, todayDate));
    } else {
      toast(error ?? 'Product not found!', 'error');
    }
  };

  const reset = () => {
    setLines([]);
    setCustomer('');
    setMethod('cash');
    setDiscount('');
  };

  const askToConfirm = () => {
    const short = lines.find((line) => line.quantity > (products.find((product) => product.id === line.id)?.actual_quantity ?? 0));
    if (lines.length === 0) {
      toast('No items in cart.', 'error');
    } else if (change < 0) {
      toast('The payment cannot be lower than the total amount.', 'error');
    } else if (short) {
      const left = products.find((product) => product.id === short.id)?.actual_quantity ?? 0;
      toast(`Not enough stock for ${short.name}: ${left} left.`, 'error');
    } else {
      setConfirmOpen(true);
    }
  };

  /** Unregistered device (no admin has logged in on it yet): the server records the sale, online only. */
  const saveOnServer = async (): Promise<Sale> =>
    (await api<{ data: Sale }>('sales', {
      method: 'POST',
      body: {
        products: lines.map((line) => ({ id: line.id, quantity: line.quantity })),
        discount: Number(discount) || 0,
        amount: Number(payment) || 0,
        payment_method: method,
        customer: customer.trim() || null,
      },
    })).data;

  /** Registered tablet: the sale gets this tablet's receipt number and is kept here until the server has it. */
  const saveOnTablet = async (): Promise<{ sale: Sale; isWaiting: boolean }> => {
    const amount = Number(payment) || 0;
    const { subtotal, discount: discountPercent } = totals(lines, Number(discount), amount);
    const invoiceNumber = await takeInvoiceNumber();
    const soldAt = nowString();

    const sale: Sale = {
      id: 0,
      invoice_number: invoiceNumber,
      customer: customer.trim() || null,
      cashier: user?.name ?? null,
      total_amount: grandTotal,
      amount_paid: amount,
      change,
      payment_method: method,
      sale_date: soldAt,
      subtotal,
      items: lines.map((line) => ({ product_id: line.id, name: line.name, quantity: line.quantity, price: line.price, subtotal: lineTotal(line) })),
    };

    const mode = await recordSale({
      receipt: sale,
      payload: {
        uuid: newUuid(),
        invoice_number: invoiceNumber,
        cashier_id: user?.id ?? 0,
        sold_at: soldAt,
        customer: sale.customer,
        payment_method: method,
        discount: discountPercent,
        amount,
        total: grandTotal,
        lines: lines.map((line) => ({ id: line.id, quantity: line.quantity, price: line.price })),
      },
    });

    // Take the sold quantities off this tablet's copy straight away.
    const sold = new Map(lines.map((line) => [line.id, line.quantity]));
    const updated = products.map((product) => (sold.has(product.id) ? { ...product, actual_quantity: product.actual_quantity - sold.get(product.id)! } : product));
    setProducts(updated);
    await saveCatalog(updated);

    return { sale, isWaiting: mode === 'offline' };
  };

  const save = async () => {
    setIsSaving(true);
    try {
      const { sale, isWaiting } = isRegistered ? await saveOnTablet() : { sale: await saveOnServer(), isWaiting: false };
      setConfirmOpen(false);
      reset();
      if (isWaiting) {
        toast('No connection: the sale is saved on this tablet and will sync later.', 'warning');
      } else {
        toast('Transaction successful!');
      }
      if (isRegistered) void syncNow();
      else void loadProducts();
      await printReceipt(sale).catch(() => toast('Sale saved, but the receipt could not be printed.', 'warning'));
    } catch (e) {
      setConfirmOpen(false);
      toast(`Payment failed: ${errorMessage(e)}`, 'error');
      if (isRegistered) void syncNow(); // refresh stock and prices after a refusal
    } finally {
      setIsSaving(false);
    }
  };

  // As many product cards per row as fit at a readable width.
  const gridWidth = isNarrow ? width : width / 2;
  const gridColumns = Math.max(1, Math.floor(gridWidth / 250));
  const itemCount = lines.reduce((sum, line) => sum + line.quantity, 0);

  const visibleProducts = search ? products.filter((product) => matchesSearch(product, search)) : products;

  return (
    <View style={[styles.page, isNarrow && styles.pageNarrow, isPhone && { padding: 4 }]}>
      {isNarrow ? (
        <View style={styles.switcher}>
          <Choice
            value={panel}
            onChange={setPanel}
            options={[
              { value: 'cart', label: `Cart (${itemCount}) \u00b7 ${money(grandTotal)}` },
              { value: 'products', label: 'Products' },
            ]}
          />
        </View>
      ) : null}

      {/* Only the cart rows scroll. The barcode box stays on top; the payment fields and Confirm stay at the bottom. */}
      <View style={[styles.left, styles.leftContent, isNarrow && panel !== 'cart' && styles.hidden]}>
        <View style={styles.buttons}>
          <Button title="Cancel" variant="outline" size="sm" onPress={reset} />
          <Button title="Find" variant="outline" size="sm" onPress={() => setFinderOpen(true)} />
        </View>

        <Field
          label="Enter Barcode"
          value={barcode}
          onChangeText={setBarcode}
          onSubmitEditing={scan}
          submitBehavior="submit"
          autoFocus
          autoCapitalize="characters"
        />

        <View style={styles.table}>
          <View style={[styles.row, styles.head]}>
            <Text style={[styles.cell, styles.wide, styles.headText]}>PRODUCT</Text>
            <Text style={[styles.cell, styles.headText]}>QTY</Text>
            <Text style={[styles.cell, styles.headText]}>PRICE</Text>
            <Text style={[styles.cell, styles.headText]}>ACTION</Text>
          </View>
          <ScrollView nestedScrollEnabled keyboardShouldPersistTaps="handled">
          {lines.length === 0 ? <Text style={styles.empty}>Enter Products</Text> : null}
          {lines.map((line) => (
            <View key={line.id} style={styles.row}>
              <Text style={[styles.cell, styles.wide, styles.bold]}>{line.name}</Text>
              <View style={styles.cell}>
                <TextInput
                  accessibilityLabel={`Quantity of ${line.name}`}
                  keyboardType="number-pad"
                  selectTextOnFocus
                  value={String(line.quantity)}
                  onChangeText={(text) => setLines((current) => setQuantity(current, line.id, Number(text)))}
                  style={styles.qty}
                />
              </View>
              <Text style={[styles.cell, styles.bold]}>{money(lineTotal(line))}</Text>
              <View style={styles.cell}>
                <Button title="Remove" variant="danger" size="sm" style={{ alignSelf: 'flex-start' }}
                  onPress={() => setLines((current) => current.filter((item) => item.id !== line.id))} />
              </View>
            </View>
          ))}
          </ScrollView>
        </View>

        {/* Shrinks and scrolls by itself only when the screen is too short (phone, keyboard open). */}
        <ScrollView style={styles.payment} contentContainerStyle={styles.paymentContent} keyboardShouldPersistTaps="handled">
        <Field label="Customer Name" value={customer} onChangeText={setCustomer} autoCapitalize="words" />

        <View style={[styles.payRow, isPhone && styles.payRowPhone]}>
          <View style={isPhone ? undefined : { flex: 1.4 }}>
            <Choice label="Payment Type" value={method} options={METHODS} onChange={setMethod} />
          </View>
          <Field label="Payment" value={payment} onChangeText={setPayment} keyboardType="decimal-pad" selectTextOnFocus containerStyle={isPhone ? undefined : { flex: 1 }} />
          <Field label="Discount (%)" value={discount} onChangeText={setDiscount} keyboardType="decimal-pad" containerStyle={isPhone ? undefined : { flex: 1 }} />
        </View>

        <View style={styles.totalRow}>
          <Text style={styles.totalLabel}>Grand Total:</Text>
          <Text style={styles.totalValue}>{money(grandTotal)}</Text>
        </View>
        <View style={styles.totalRow}>
          <Text style={styles.totalLabel}>Change:</Text>
          <Text style={[styles.totalValue, change < 0 && { color: colors.danger }]}>{money(change)}</Text>
        </View>

        </ScrollView>

        <Button title="Confirm" size="lg" onPress={askToConfirm} />
      </View>

      <View style={[styles.right, isNarrow && panel !== 'products' && styles.hidden]}>
        <Field placeholder="Search products..." value={search} onChangeText={setSearch} containerStyle={{ marginHorizontal: 6, marginBottom: 6 }} />
        {isLoading ? (
          <ActivityIndicator size="large" color={colors.bar} style={{ marginTop: 40 }} />
        ) : loadError ? (
          <View style={styles.state}>
            <Text style={styles.stateText}>{loadError}</Text>
            <Button title="Try again" onPress={() => { setIsLoading(true); void loadProducts(); }} />
          </View>
        ) : (
          <FlatList
            data={visibleProducts}
            key={gridColumns}
            numColumns={gridColumns}
            keyExtractor={(product) => String(product.id)}
            keyboardShouldPersistTaps="handled"
            initialNumToRender={12}
            ListEmptyComponent={<Text style={styles.empty}>No products found.</Text>}
            renderItem={({ item }) => (
              <ProductCard product={item} expired={isExpired(item.expiration_date, todayDate)} onAdd={addProduct} />
            )}
          />
        )}
      </View>

      <FinderDialog visible={finderOpen} products={products} onAdd={addProduct} onClose={() => setFinderOpen(false)} />

      <ConfirmDialog
        visible={confirmOpen}
        title="Would you like to continue to payment?"
        message="You won't be able to revert this!"
        cancelLabel="Cancel!"
        loading={isSaving}
        onConfirm={save}
        onCancel={() => setConfirmOpen(false)}
      />

      <ConfirmDialog
        visible={expiredToAdd !== null}
        title="Expired product"
        message={`${expiredToAdd?.name} expired on ${expiredToAdd?.expiration_date}. Add it to the cart anyway?`}
        confirmLabel="Add anyway"
        onConfirm={() => {
          if (expiredToAdd) putInCart(expiredToAdd);
          setExpiredToAdd(null);
        }}
        onCancel={() => setExpiredToAdd(null)}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, flexDirection: 'row', padding: 10, gap: 10 },
  pageNarrow: { flexDirection: 'column' },
  switcher: { alignItems: 'center' },
  hidden: { display: 'none' },
  payRowPhone: { flexDirection: 'column', alignItems: 'stretch' },
  left: { flex: 1, backgroundColor: colors.card, borderRadius: 10 },
  leftContent: { padding: 14, gap: 12 },
  right: { flex: 1, backgroundColor: colors.card, borderRadius: 10, padding: 8 },
  buttons: { flexDirection: 'row', gap: 8 },
  table: { flex: 1, minHeight: 130, borderWidth: 1, borderColor: '#e5e7eb', borderRadius: 8, overflow: 'hidden' },
  payment: { flexGrow: 0, flexShrink: 1 },
  paymentContent: { gap: 12 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 10, paddingHorizontal: 12, borderBottomWidth: 1, borderBottomColor: '#f3f4f6' },
  head: { backgroundColor: '#f9fafb' },
  headText: { fontSize: 12, fontWeight: '700', color: '#374151' },
  cell: { flex: 1, fontSize: 14, color: colors.text },
  wide: { flex: 2 },
  bold: { fontWeight: '600' },
  qty: { width: '90%', maxWidth: 70, borderWidth: 1, borderColor: colors.border, borderRadius: 6, textAlign: 'center', paddingVertical: 6, fontSize: 15, color: colors.text },
  empty: { textAlign: 'center', padding: 16, color: colors.muted },
  payRow: { flexDirection: 'row', gap: 10, alignItems: 'flex-end' },
  totalRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  totalLabel: { fontSize: 20, fontWeight: '700', color: colors.text },
  totalValue: { fontSize: 24, fontWeight: '700', color: colors.text },
  state: { alignItems: 'center', gap: 12, marginTop: 40, paddingHorizontal: 20 },
  stateText: { fontSize: 16, color: colors.text, textAlign: 'center' },
});
