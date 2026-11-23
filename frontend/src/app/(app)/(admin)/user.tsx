import { useState } from 'react';
import { Text, View } from 'react-native';

import { api, errorMessage } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { useRequest } from '@/lib/useRequest';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { DataTable, type Column } from '@/ui/DataTable';
import { ConfirmDialog, Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { Screen, screenStyles } from '@/ui/Screen';
import { useToast } from '@/ui/Toast';

type Role = 'user' | 'admin';
type UserRow = { id: number; name: string; email: string; role: Role; created_at: string | null; has_pin: boolean };
type Form = { id: number | null; name: string; email: string; role: Role; password: string; pin: string };

const ROLES: { value: Role; label: string }[] = [
  { value: 'user', label: 'Cashier' },
  { value: 'admin', label: 'Admin' },
];
const NEW: Form = { id: null, name: '', email: '', role: 'user', password: '', pin: '' };

export default function UserScreen() {
  const toast = useToast();
  const { user: me } = useAuth();
  const { data, error, isLoading, reload } = useRequest<{ data: UserRow[] }>('users');
  const [form, setForm] = useState<Form | null>(null);
  const [formError, setFormError] = useState('');
  const [removing, setRemoving] = useState<UserRow | null>(null);
  const [busy, setBusy] = useState(false);

  const save = async () => {
    if (!form) return;
    setBusy(true);
    try {
      const body = { name: form.name.trim(), email: form.email.trim(), role: form.role, password: form.password || undefined, pin: form.pin || undefined };
      const result = await api<{ message: string }>(form.id ? `users/${form.id}` : 'users', { method: form.id ? 'PUT' : 'POST', body });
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
      toast((await api<{ message: string }>(`users/${removing.id}`, { method: 'DELETE' })).message);
      reload();
    } catch (e) {
      toast(errorMessage(e), 'error');
    } finally {
      setBusy(false);
      setRemoving(null);
    }
  };

  const columns: Column<UserRow>[] = [
    { title: 'Id', flex: 0.5, render: (row) => row.id },
    { title: 'Name', flex: 2, render: (row) => row.name },
    { title: 'Email', flex: 2.5, render: (row) => row.email },
    { title: 'Role', render: (row) => (row.role === 'admin' ? 'Admin' : 'Cashier') },
    { title: 'Till PIN', render: (row) => (row.has_pin ? 'Set' : 'Not set') },
    { title: 'Date Created', flex: 1.5, render: (row) => row.created_at?.slice(0, 10) ?? '' },
    {
      title: 'Action', flex: 1.5, render: (row) => (
        <View style={screenStyles.rowActions}>
          <Button title="Remove" variant="danger" size="sm" disabled={row.id === me?.id} onPress={() => setRemoving(row)} />
          <Button title="Edit" size="sm" onPress={() => { setFormError(''); setForm({ id: row.id, name: row.name, email: row.email, role: row.role, password: '', pin: '' }); }} />
        </View>
      ),
    },
  ];

  return (
    <Screen title="Users" actions={<Button title="Add User" size="sm" onPress={() => { setFormError(''); setForm(NEW); }} />}>
      <DataTable columns={columns} rows={data?.data ?? []} keyOf={(row) => row.id} isLoading={isLoading} error={error} onRetry={reload} minWidth={820} />

      <Dialog visible={form !== null} title={form?.id ? 'Edit Item' : 'Add New Item'} onClose={() => setForm(null)} width={460}>
        {form ? (
          <View style={screenStyles.form}>
            {formError ? <Text style={screenStyles.formError}>{formError}</Text> : null}
            <Field label="Name" value={form.name} onChangeText={(name) => setForm({ ...form, name })} autoCapitalize="words" autoFocus />
            <Field label="Email" value={form.email} onChangeText={(email) => setForm({ ...form, email })} keyboardType="email-address" />
            <Choice label="Role" value={form.role} options={ROLES} onChange={(role) => setForm({ ...form, role })} />
            <Field
              label={form.id ? 'New Password (leave empty to keep the current one)' : 'Password'}
              value={form.password}
              onChangeText={(password) => setForm({ ...form, password })}
              secureTextEntry
            />
            <Field
              label={form.id ? 'New till PIN, 4 to 6 digits (leave empty to keep the current one)' : 'Till PIN, 4 to 6 digits (for logging in on a tablet)'}
              value={form.pin}
              onChangeText={(pin) => setForm({ ...form, pin })}
              keyboardType="number-pad"
              secureTextEntry
              maxLength={6}
            />
            <View style={dialogStyles.actions}>
              <Button title="Cancel" variant="outline" onPress={() => setForm(null)} />
              <Button title="Save" onPress={save} loading={busy} />
            </View>
          </View>
        ) : null}
      </Dialog>

      <ConfirmDialog
        visible={removing !== null}
        title="Remove user"
        message={`Are you sure, you want to delete ${removing?.name}?`}
        confirmLabel="Remove"
        loading={busy}
        onConfirm={remove}
        onCancel={() => setRemoving(null)}
      />
    </Screen>
  );
}
