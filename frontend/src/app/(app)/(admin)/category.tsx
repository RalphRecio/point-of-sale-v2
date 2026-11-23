import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { api, errorMessage } from '@/lib/api';
import { useRequest } from '@/lib/useRequest';
import { Button } from '@/ui/Button';
import { DataTable, type Column } from '@/ui/DataTable';
import { ConfirmDialog, Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { Screen, screenStyles } from '@/ui/Screen';
import { colors } from '@/ui/theme';
import { useToast } from '@/ui/Toast';

export type Category = { id: number; description: string; color: string; created_at: string | null };
type Form = { id: number | null; description: string; color: string };

const SWATCHES = ['#0000FF', '#8B4513', '#FF69B4', '#16A34A', '#DC2626', '#F59E0B', '#7C3AED', '#0891B2', '#6B7280'];
const NEW: Form = { id: null, description: '', color: SWATCHES[0]! };

export default function CategoryScreen() {
  const toast = useToast();
  const { data, error, isLoading, reload } = useRequest<{ data: Category[] }>('categories');
  const [form, setForm] = useState<Form | null>(null);
  const [formError, setFormError] = useState('');
  const [removing, setRemoving] = useState<Category | null>(null);
  const [busy, setBusy] = useState(false);

  const save = async () => {
    if (!form) return;
    setBusy(true);
    try {
      const body = { description: form.description.trim(), color: form.color };
      const result = await api<{ message: string }>(form.id ? `categories/${form.id}` : 'categories', { method: form.id ? 'PUT' : 'POST', body });
      toast(result.message);
      setForm(null);
      reload();
    } catch (e) {
      setFormError(errorMessage(e));
    } finally {
      setBusy(false);
    }
  };

  const remove = async () => {
    if (!removing) return;
    setBusy(true);
    try {
      toast((await api<{ message: string }>(`categories/${removing.id}`, { method: 'DELETE' })).message);
      reload();
    } catch (e) {
      toast(errorMessage(e), 'error');
    } finally {
      setBusy(false);
      setRemoving(null);
    }
  };

  const columns: Column<Category>[] = [
    { title: 'Id', flex: 0.5, render: (row) => row.id },
    { title: 'Description', flex: 2, render: (row) => row.description },
    { title: 'Color', render: (row) => <View style={[styles.swatch, { backgroundColor: row.color }]} /> },
    { title: 'Date Created', flex: 1.5, render: (row) => row.created_at?.slice(0, 10) ?? '' },
    {
      title: 'Action', flex: 1.5, render: (row) => (
        <View style={screenStyles.rowActions}>
          <Button title="Remove" variant="danger" size="sm" onPress={() => setRemoving(row)} />
          <Button title="Edit" size="sm" onPress={() => { setFormError(''); setForm({ id: row.id, description: row.description, color: row.color }); }} />
        </View>
      ),
    },
  ];

  return (
    <Screen title="Category" actions={<Button title="Add Category" size="sm" onPress={() => { setFormError(''); setForm(NEW); }} />}>
      <DataTable columns={columns} rows={data?.data ?? []} keyOf={(row) => row.id} isLoading={isLoading} error={error} onRetry={reload} minWidth={560} />

      <Dialog visible={form !== null} title={form?.id ? 'Edit Item' : 'Add New Item'} onClose={() => setForm(null)} width={460}>
        {form ? (
          <View style={screenStyles.form}>
            {formError ? <Text style={screenStyles.formError}>{formError}</Text> : null}
            <Field label="Description" value={form.description} onChangeText={(description) => setForm({ ...form, description })} autoCapitalize="words" autoFocus />
            <Field label="Color" value={form.color} onChangeText={(color) => setForm({ ...form, color })} autoCapitalize="characters" maxLength={7} />
            <View style={styles.swatches}>
              {SWATCHES.map((color) => (
                <Pressable key={color} accessibilityRole="button" accessibilityLabel={`Color ${color}`} onPress={() => setForm({ ...form, color })}
                  style={[styles.pick, { backgroundColor: color }, form.color.toUpperCase() === color && styles.picked]} />
              ))}
            </View>
            <View style={dialogStyles.actions}>
              <Button title="Cancel" variant="outline" onPress={() => setForm(null)} />
              <Button title="Save" onPress={save} loading={busy} />
            </View>
          </View>
        ) : null}
      </Dialog>

      <ConfirmDialog
        visible={removing !== null}
        title="Remove category"
        message={`Are you sure, you want to delete "${removing?.description}"? Products in it are kept without a category.`}
        confirmLabel="Remove"
        loading={busy}
        onConfirm={remove}
        onCancel={() => setRemoving(null)}
      />
    </Screen>
  );
}

const styles = StyleSheet.create({
  swatch: { width: 60, height: 24, borderRadius: 4 },
  swatches: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  pick: { width: 36, height: 36, borderRadius: 6, borderWidth: 2, borderColor: 'transparent' },
  picked: { borderColor: colors.text },
});
