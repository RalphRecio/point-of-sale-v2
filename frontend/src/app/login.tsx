import { Redirect } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, StyleSheet, Text, View } from 'react-native';

import { useSyncStatus } from '@/features/offline/status';
import { loadCashiers, syncNow, type Cashier } from '@/features/offline/sync';
import { errorMessage, getBaseUrl, setBaseUrl } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { SERVER_HISTORY_KEY, SERVER_KEY, serverUrl } from '@/lib/serverUrl';
import { storage } from '@/lib/storage';
import { Button } from '@/ui/Button';
import { Choice } from '@/ui/Choice';
import { Dialog, dialogStyles } from '@/ui/Dialog';
import { Field } from '@/ui/Field';
import { colors } from '@/ui/theme';

// the browser always uses the server it was opened from
const hasServerSetting = Platform.OS !== 'web';

export default function LoginScreen() {
  const { user, login, loginWithPin } = useAuth();
  const { version, isOnline } = useSyncStatus();

  const [cashiers, setCashiers] = useState<Cashier[]>([]);
  const [usePassword, setUsePassword] = useState(false);
  const [cashierId, setCashierId] = useState<number | null>(null);
  const [pin, setPin] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  // null while the server address box is closed
  const [server, setServer] = useState<string | null>(null);
  const [serverError, setServerError] = useState('');
  const [history, setHistory] = useState<string[]>([]);
  const taps = useRef({ top: 0, bottom: 0 });

  // The cashier list is the tablet's saved copy, so the PIN login is there with no connection.
  useEffect(() => {
    void loadCashiers().then(setCashiers);
  }, [version]);

  if (user) return <Redirect href="/pos" />;

  const pinMode = cashiers.length > 0 && !usePassword;
  const cashier = cashiers.find((item) => item.id === cashierId);

  const submit = async () => {
    setBusy(true);
    setError('');
    try {
      if (pinMode) {
        if (cashier) await loginWithPin(cashier, pin);
      } else {
        await login(email.trim(), password);
      }
    } catch (e) {
      setError(errorMessage(e));
      setPin('');
    } finally {
      setBusy(false);
    }
  };

  const openServer = async () => {
    setHistory(JSON.parse((await storage.get(SERVER_HISTORY_KEY)) ?? '[]'));
    setServer(getBaseUrl());
    setServerError('');
  };

  // The setting is hidden from cashiers: tap the top of the screen 5 times, then the bottom 3 times.
  const tapTop = () => {
    taps.current = { top: taps.current.top + 1, bottom: 0 };
  };
  const tapBottom = () => {
    const bottom = taps.current.top >= 5 ? taps.current.bottom + 1 : 0;
    taps.current = bottom >= 3 || bottom === 0 ? { top: 0, bottom: 0 } : { ...taps.current, bottom };
    if (bottom >= 3) void openServer();
  };

  const saveServer = async () => {
    try {
      // an empty box goes back to the address built into the app
      const url = server?.trim() ? serverUrl(server) : null;
      setBaseUrl(url);
      await (url ? storage.set(SERVER_KEY, url) : storage.remove(SERVER_KEY));
      // addresses used before stay in the list, newest first
      if (url) await storage.set(SERVER_HISTORY_KEY, JSON.stringify([url, ...history.filter((item) => item !== url)].slice(0, 8)));
      setServer(null);
      setError('');
      void syncNow();
    } catch {
      setServerError('That is not a valid address. Example: 192.168.1.10');
    }
  };

  return (
    <KeyboardAvoidingView style={styles.page} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      {hasServerSetting ? (
        <>
          <Pressable accessible={false} style={[styles.tapZone, { top: 0 }]} onPress={tapTop} />
          <Pressable accessible={false} style={[styles.tapZone, { bottom: 0 }]} onPress={tapBottom} />
        </>
      ) : null}
      {/* taps on the heading fall through to the hidden zone behind it */}
      <View style={styles.heading}>
        <Text style={styles.title}>BABY ANGELIC PHARMACY</Text>
        <Text style={styles.address}>167 Country Drive Street, Country Homes Subdv., 4024</Text>
      </View>
      <View style={styles.card}>
        {pinMode ? (
          <>
            <Choice label="Cashier" value={cashierId} options={cashiers.map((item) => ({ value: item.id as number | null, label: item.name }))} onChange={setCashierId} />
            <Field label="PIN" value={pin} onChangeText={setPin} keyboardType="number-pad" secureTextEntry maxLength={6}
              onSubmitEditing={submit} error={error} containerStyle={{ marginTop: 14 }} />
          </>
        ) : (
          <>
            <Field label="Email" value={email} onChangeText={setEmail} keyboardType="email-address" error={error} autoFocus />
            <Field label="Password" value={password} onChangeText={setPassword} secureTextEntry onSubmitEditing={submit} containerStyle={{ marginTop: 14 }} />
          </>
        )}

        {!isOnline ? <Text style={styles.offline}>No connection to the server. {pinMode ? 'PIN login still works.' : 'Email login needs the server.'}</Text> : null}

        <View style={styles.footer}>
          {cashiers.length > 0 ? (
            <Pressable accessibilityRole="button" onPress={() => { setUsePassword(!usePassword); setError(''); }}>
              <Text style={styles.switch}>{usePassword ? 'Log in with PIN' : 'Log in with email and password'}</Text>
            </Pressable>
          ) : <View />}
          <Button title="LOG IN" onPress={submit} loading={busy} disabled={pinMode ? !cashier || pin.length < 4 : !email || !password} />
        </View>
      </View>

      <Dialog visible={server !== null} title="Server address" onClose={() => setServer(null)} width={460}>
        <Field label="Address of the server PC" value={server ?? ''} onChangeText={setServer} keyboardType="url" placeholder="192.168.1.10"
          onSubmitEditing={saveServer} error={serverError} />
        {history.length > 0 ? <Text style={styles.historyTitle}>Used before (tap to pick)</Text> : null}
        {history.map((item) => (
          <Pressable key={item} accessibilityRole="button" style={[styles.historyItem, item === server && styles.historyOn]} onPress={() => { setServer(item); setServerError(''); }}>
            <Text style={styles.historyText}>{item}</Text>
          </Pressable>
        ))}
        <View style={dialogStyles.actions}>
          <Button title="Cancel" variant="gray" onPress={() => setServer(null)} />
          <Button title="SAVE" onPress={saveServer} />
        </View>
      </Dialog>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  page: { flex: 1, backgroundColor: colors.page, alignItems: 'center', justifyContent: 'center', padding: 16 },
  title: { fontSize: 26, fontWeight: '800', color: colors.bar },
  address: { fontSize: 13, color: colors.text, marginTop: 6, marginBottom: 18 },
  card: { width: '100%', maxWidth: 460, backgroundColor: colors.card, borderRadius: 10, padding: 22, elevation: 3, shadowColor: '#000', shadowOpacity: 0.1, shadowRadius: 8, shadowOffset: { width: 0, height: 2 } },
  offline: { color: colors.warning, fontSize: 13, marginTop: 12 },
  footer: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: 18 },
  heading: { alignItems: 'center', pointerEvents: 'none' },
  tapZone: { position: 'absolute', left: 0, right: 0, height: 90 },
  historyTitle: { fontSize: 13, color: colors.muted, marginTop: 14, marginBottom: 4 },
  historyItem: { paddingVertical: 10, paddingHorizontal: 10, borderWidth: 1, borderColor: colors.border, borderRadius: 8, marginTop: 6 },
  historyOn: { borderColor: colors.bar, backgroundColor: colors.inputBg },
  historyText: { fontSize: 15, color: colors.text },
  switch: { color: colors.bar, fontSize: 14, textDecorationLine: 'underline' },
});
