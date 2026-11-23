import { useState } from 'react';
import { Text, View } from 'react-native';

import { api, errorMessage } from '@/lib/api';
import { downloadFile } from '@/lib/download';
import { money } from '@/lib/format';
import { useRequest } from '@/lib/useRequest';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { DataTable, type Column } from '@/ui/DataTable';
import { ConfirmDialog, Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { FormRow, Screen, screenStyles } from '@/ui/Screen';
import { colors } from '@/ui/theme';
import { useToast } from '@/ui/Toast';
import { useLayout } from '@/ui/useLayout';

import type { Category } from './category';

type Product = {
  id: number;
  name: string;
  description: string | null;
  generic_name: string | null;
  expiration_date: string | null;
  classification_id: number | null;
  classification: { id: number; description: string } | null;
  cost_price: string;
  selling_price: string;
  actual_quantity: number;
  barcode: string | null;
};
type Page = { data: Product[]; current_page: number; last_page: number; total: number };

// Every form value is text while it is being typed; it is converted when saved.
type Form = {
  id: number | null;
  name: string;
  description: string;
  generic_name: string;
  expiration_date: string;
  classification_id: number | null;
  cost_price: string;
  selling_price: string;
  stock_quantity: string;
  barcode: string;
};
type Filters = { search: string; name: string; barcode: string; selling_price: string; cost_price: string; expiration_from: string; expiration_to: string };
type StockForm = { product: Product; change_type: 'restock' | 'return'; quantity: string };

const NEW: Form = { id: null, name: '', description: '', generic_name: '', expiration_date: '', classification_id: null, cost_price: '', selling_price: '', stock_quantity: '', barcode: '' };
const NO_FILTERS: Filters = { search: '', name: '', barcode: '', selling_price: '', cost_price: '', expiration_from: '', expiration_to: '' };
const STOCK_TYPES: { value: StockForm['change_type']; label: string }[] = [
  { value: 'restock', label: 'Restock' },
  { value: 'return', label: 'Return' },
];

export default function InventoryScreen() {
  const toast = useToast();
  const { isPhone } = useLayout();
  const [draft, setDraft] = useState<Filters>(NO_FILTERS);
  const [filters, setFilters] = useState<Filters>(NO_FILTERS);
  const [pageNumber, setPageNumber] = useState(1);
  const [showFilters, setShowFilters] = useState(false);

  const { data: page, error, isLoading, reload } = useRequest<Page>('products', { ...filters, page: pageNumber });
  const { data: categories } = useRequest<{ data: Category[] }>('categories');

  const [form, setForm] = useState<Form | null>(null);
  const [formError, setFormError] = useState('');
  const [stock, setStock] = useState<StockForm | null>(null);
  const [removing, setRemoving] = useState<Product | null>(null);
  const [busy, setBusy] = useState(false);

  const apply = (next: Filters) => {
    setDraft(next);
    setFilters(next);
    setPageNumber(1);
  };

  const edit = (product: Product) => {
    setFormError('');
    setForm({
      id: product.id,
      name: product.name,
      description: product.description ?? '',
      generic_name: product.generic_name ?? '',
      expiration_date: product.expiration_date ?? '',
      classification_id: product.classification_id,
      cost_price: product.cost_price,
      selling_price: product.selling_price,
      stock_quantity: '',
      barcode: product.barcode ?? '',
    });
  };

  /** Runs one change, shows the server's message, and reloads the list. Returns whether it worked. */
  const run = async (request: () => Promise<{ message: string }>, onError: (message: string) => void) => {
    setBusy(true);
    try {
      toast((await request()).message);
      reload();
      return true;
    } catch (e) {
      onError(errorMessage(e));
      return false;
    } finally {
      setBusy(false);
    }
  };

  const save = async () => {
    if (!form) return;
    const { id, stock_quantity, ...fields } = form;
    const body = {
      ...fields,
      name: fields.name.trim(),
      description: fields.description || null,
      generic_name: fields.generic_name || null,
      expiration_date: fields.expiration_date || null,
      barcode: fields.barcode.trim() || null,
      ...(id ? {} : { stock_quantity }),
    };
    if (await run(() => api(id ? `products/${id}` : 'products', { method: id ? 'PUT' : 'POST', body }), setFormError)) setForm(null);
  };

  const saveStock = async () => {
    if (!stock) return;
    const body = { change_type: stock.change_type, quantity: stock.quantity };
    if (await run(() => api(`products/${stock.product.id}/stock`, { method: 'POST', body }), setFormError)) setStock(null);
  };

  const remove = async () => {
    if (!removing) return;
    await run(() => api(`products/${removing.id}`, { method: 'DELETE' }), (message) => toast(message, 'error'));
    setRemoving(null);
  };

  const exportProducts = () => downloadFile('products/export', 'Products.xlsx').catch((e) => toast(errorMessage(e), 'error'));

  const columns: Column<Product>[] = [
    { title: 'Id', flex: 0.6, render: (row) => row.id },
    { title: 'Name', flex: 2, render: (row) => row.name },
    { title: 'Expiration Date', flex: 1.2, render: (row) => row.expiration_date ?? '' },
    { title: 'Category', flex: 1.2, render: (row) => row.classification?.description ?? '' },
    { title: 'Generic Name', flex: 1.4, render: (row) => row.generic_name ?? '' },
    { title: 'Cost Price', render: (row) => money(Number(row.cost_price)) },
    { title: 'Selling Price', render: (row) => money(Number(row.selling_price)) },
    { title: 'Stock', flex: 0.7, render: (row) => <Text style={{ color: row.actual_quantity <= 0 ? colors.danger : colors.text, fontSize: 14 }}>{row.actual_quantity}</Text> },
    { title: 'Barcode', flex: 1.6, render: (row) => <Text style={{ fontWeight: '700', fontSize: 13, color: colors.text }}>{row.barcode}</Text> },
    {
      title: 'Action', flex: 2.4, render: (row) => (
        <View style={screenStyles.rowActions}>
          <Button title="Remove" variant="danger" size="sm" onPress={() => setRemoving(row)} />
          <Button title="Edit" size="sm" onPress={() => edit(row)} />
          <Button title="Stock" size="sm" onPress={() => { setFormError(''); setStock({ product: row, change_type: 'restock', quantity: '' }); }} />
        </View>
      ),
    },
  ];

  const filterField = (key: keyof Filters, label: string, placeholder?: string) => (
    <Field label={label} placeholder={placeholder} value={draft[key]} onChangeText={(text) => setDraft({ ...draft, [key]: text })} containerStyle={{ width: 160 }} />
  );

  const formField = (key: Exclude<keyof Form, 'id' | 'classification_id'>, label: string, extra: object = {}) =>
    form ? <Field label={label} value={form[key]} onChangeText={(text) => setForm({ ...form, [key]: text })} containerStyle={isPhone ? undefined : { flex: 1 }} {...extra} /> : null;

  return (
    <Screen title="Inventory" actions={<Button title="Add" size="sm" onPress={() => { setFormError(''); setForm(NEW); }} />}>
      <View style={screenStyles.toolbar}>
        <Button title="Filter" variant="outline" size="sm" onPress={() => setShowFilters((open) => !open)} />
        <Button title="Export" variant="outline" size="sm" onPress={() => void exportProducts()} />
        <Field placeholder="Search name, generic name or barcode" value={draft.search} onChangeText={(search) => setDraft({ ...draft, search })}
          onSubmitEditing={() => apply(draft)} containerStyle={{ flexGrow: 1, flexBasis: 220, maxWidth: 360, marginLeft: 'auto' }} />
      </View>

      {showFilters ? (
        <View style={screenStyles.toolbar}>
          {filterField('name', 'Name')}
          {filterField('expiration_from', 'Expiration from', 'YYYY-MM-DD')}
          {filterField('expiration_to', 'Expiration to', 'YYYY-MM-DD')}
          {filterField('barcode', 'Barcode')}
          {filterField('selling_price', 'Selling Price')}
          {filterField('cost_price', 'Cost Price')}
          <Button title="Apply" onPress={() => apply(draft)} />
          <Button title="Reset" variant="outline" onPress={() => apply(NO_FILTERS)} />
        </View>
      ) : null}

      <DataTable columns={columns} rows={page?.data ?? []} keyOf={(row) => row.id} isLoading={isLoading} error={error} onRetry={reload} emptyText="No matching records found" minWidth={1100} />

      <View style={screenStyles.pager}>
        <Text style={screenStyles.muted}>{page ? `Page ${page.current_page} of ${page.last_page} (${page.total} entries)` : ''}</Text>
        <View style={screenStyles.rowActions}>
          <Button title="Previous" variant="outline" size="sm" disabled={isLoading || pageNumber <= 1} onPress={() => setPageNumber(pageNumber - 1)} />
          <Button title="Next" variant="outline" size="sm" disabled={isLoading || !page || pageNumber >= page.last_page} onPress={() => setPageNumber(pageNumber + 1)} />
        </View>
      </View>

      <Dialog visible={form !== null} title={form?.id ? 'Edit Item' : 'Add New Item'} onClose={() => setForm(null)} width={720}>
        {form ? (
          <View style={screenStyles.form}>
            {formError ? <Text style={screenStyles.formError}>{formError}</Text> : null}
            <FormRow>
              {formField('name', 'Item Name', { autoCapitalize: 'words', autoFocus: true })}
              {formField('description', 'Description')}
            </FormRow>
            <FormRow>
              {formField('generic_name', 'Generic Name')}
              {formField('expiration_date', 'Expiration Date', { placeholder: 'YYYY-MM-DD' })}
            </FormRow>
            <Choice
              label="Category"
              value={form.classification_id}
              options={[{ value: null, label: 'None' }, ...(categories?.data ?? []).map((category) => ({ value: category.id as number | null, label: category.description }))]}
              onChange={(classification_id) => setForm({ ...form, classification_id })}
            />
            <FormRow>
              {formField('cost_price', 'Cost Price', { keyboardType: 'decimal-pad' })}
              {formField('selling_price', 'Selling Price', { keyboardType: 'decimal-pad' })}
            </FormRow>
            <FormRow>
              {form.id ? null : formField('stock_quantity', 'Stock Quantity', { keyboardType: 'number-pad' })}
              {formField('barcode', 'Barcode', { autoCapitalize: 'characters' })}
            </FormRow>
            {form.id ? <Text style={screenStyles.muted}>To change the quantity, use the Stock button on the row.</Text> : null}
            <View style={dialogStyles.actions}>
              <Button title="Cancel" variant="outline" onPress={() => setForm(null)} />
              <Button title="Save" onPress={save} loading={busy} />
            </View>
          </View>
        ) : null}
      </Dialog>

      <Dialog visible={stock !== null} title="Update Stock" onClose={() => setStock(null)} width={420}>
        {stock ? (
          <View style={screenStyles.form}>
            <Text style={screenStyles.muted}>{stock.product.name}: {stock.product.actual_quantity} in stock</Text>
            {formError ? <Text style={screenStyles.formError}>{formError}</Text> : null}
            <Choice value={stock.change_type} options={STOCK_TYPES} onChange={(change_type) => setStock({ ...stock, change_type })} />
            <Field label="Stock" value={stock.quantity} onChangeText={(quantity) => setStock({ ...stock, quantity })} keyboardType="number-pad" autoFocus />
            <View style={dialogStyles.actions}>
              <Button title="Cancel" variant="outline" onPress={() => setStock(null)} />
              <Button title="Save" onPress={saveStock} loading={busy} />
            </View>
          </View>
        ) : null}
      </Dialog>

      <ConfirmDialog
        visible={removing !== null}
        title="Remove product"
        message={`Are you sure, you want to delete ${removing?.name}?`}
        confirmLabel="Remove"
        loading={busy}
        onConfirm={remove}
        onCancel={() => setRemoving(null)}
      />
    </Screen>
  );
}
