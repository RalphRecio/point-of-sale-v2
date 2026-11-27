import { usePathname, useRouter, type Href } from 'expo-router';
import { Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import { useSyncStatus } from '@/features/offline/status';
import { syncNow } from '@/features/offline/sync';
import { useAuth } from '@/lib/auth';

import { colors } from './theme';
import { useLayout } from './useLayout';

type Item = { label: string; href: Href; adminOnly?: boolean };

// Same menu and order as the web system, plus the Audit Trail (app only).
const MENU: Item[] = [
  { label: 'POS', href: '/pos' },
  { label: 'Dashboard', href: '/dashboard', adminOnly: true },
  { label: 'Inventory', href: '/inventory', adminOnly: true },
  { label: 'Manage Users', href: '/user', adminOnly: true },
  { label: 'Manage Category', href: '/category', adminOnly: true },
  { label: 'Transaction', href: '/transaction' },
  { label: 'Audit Trail', href: '/audit', adminOnly: true },
];

export function TopBar() {
  const { user, logout } = useAuth();
  const router = useRouter();
  const pathname = usePathname();
  const insets = useSafeAreaInsets();
  const { isNarrow, isPhone } = useLayout();
  const { isRegistered, isOnline, pending, prefix } = useSyncStatus();

  const waiting = pending > 0 ? ` \u00b7 ${pending} ${isPhone ? 'waiting' : `${pending === 1 ? 'sale' : 'sales'} waiting to sync`}` : '';
  const statusText = !isRegistered ? 'Offline mode not set up' : `${prefix} \u00b7 ${isOnline ? 'Online' : 'Offline'}${waiting}`;

  const menu = (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} style={styles.menu} contentContainerStyle={styles.menuContent}>
      {MENU.filter((item) => !item.adminOnly || user?.role === 'admin').map((item) => {
        const active = pathname === item.href;
        return (
          <Pressable key={item.label} accessibilityRole="link" onPress={() => router.replace(item.href)} style={styles.link}>
            <Text style={[styles.linkText, active && styles.active]}>{item.label}</Text>
          </Pressable>
        );
      })}
    </ScrollView>
  );

  const account = (
    <View style={styles.user}>
      <Pressable accessibilityRole="button" accessibilityLabel={`${statusText}. Sync now`} onPress={() => void syncNow()}
        style={[styles.status, { backgroundColor: !isRegistered ? '#6b7280' : isOnline && pending === 0 ? '#16a34a' : '#d97706' }]}>
        <Text style={styles.statusText} numberOfLines={1}>{statusText}</Text>
      </Pressable>
      <Text style={styles.userName} numberOfLines={1}>{user?.name}</Text>
      <Pressable accessibilityRole="button" onPress={() => void logout()} style={styles.logout}>
        <Text style={styles.logoutText}>Log Out</Text>
      </Pressable>
    </View>
  );

  // Narrow screens: the account line sits above a menu that scrolls sideways.
  return (
    <View style={[styles.bar, isNarrow ? styles.barNarrow : styles.barWide, { paddingTop: insets.top + 8, paddingLeft: insets.left + 12, paddingRight: insets.right + 12 }]}>
      {isNarrow ? (
        <>
          <View style={styles.accountRow}>{account}</View>
          {menu}
        </>
      ) : (
        <>
          {menu}
          {account}
        </>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  bar: { backgroundColor: colors.bar, paddingBottom: 8 },
  barWide: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  barNarrow: { gap: 6 },
  accountRow: { flexDirection: 'row', justifyContent: 'flex-end' },
  menu: { flexGrow: 1, flexShrink: 1 },
  menuContent: { alignItems: 'center', gap: 2 },
  link: { paddingHorizontal: 12, paddingVertical: 10 },
  linkText: { color: '#e0e7ff', fontSize: 15, fontWeight: '600' },
  active: { color: '#fff', textDecorationLine: 'underline' },
  user: { flexDirection: 'row', alignItems: 'center', gap: 10, flexShrink: 1 },
  status: { borderRadius: 12, paddingHorizontal: 10, paddingVertical: 5, flexShrink: 1 },
  statusText: { color: '#fff', fontSize: 12, fontWeight: '700' },
  userName: { color: '#fff', fontSize: 14, flexShrink: 1, maxWidth: 160 },
  logout: { backgroundColor: '#fff', borderRadius: 6, paddingHorizontal: 12, paddingVertical: 8 },
  logoutText: { color: colors.text, fontSize: 14, fontWeight: '600' },
});
