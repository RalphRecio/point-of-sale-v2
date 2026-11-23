import { type ReactNode } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { colors } from './theme';
import { useLayout } from './useLayout';

/** The white card with a title that every module screen sits in. */
export function Screen({ title, actions, children }: { title: string; actions?: ReactNode; children: ReactNode }) {
  const { isPhone } = useLayout();
  return (
    <View style={[styles.page, isPhone && { padding: 4 }]}>
      <View style={[styles.card, isPhone && { padding: 10 }]}>
        <View style={styles.header}>
          <Text style={styles.title}>{title}</Text>
          <View style={styles.actions}>{actions}</View>
        </View>
        {children}
      </View>
    </View>
  );
}

/** Two form fields side by side; one under the other on a phone. */
export function FormRow({ children }: { children: ReactNode }) {
  const { isPhone } = useLayout();
  return <View style={isPhone ? screenStyles.form : screenStyles.formRow}>{children}</View>;
}

export const screenStyles = StyleSheet.create({
  toolbar: { flexDirection: 'row', flexWrap: 'wrap', gap: 10, alignItems: 'flex-end', marginBottom: 10 },
  rowActions: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  pager: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', paddingTop: 10 },
  muted: { fontSize: 13, color: colors.muted },
  formError: { color: colors.danger, fontSize: 14, marginBottom: 8 },
  form: { gap: 12 },
  formRow: { flexDirection: 'row', gap: 12 },
});

const styles = StyleSheet.create({
  page: { flex: 1, padding: 10 },
  card: { flex: 1, backgroundColor: colors.card, borderRadius: 10, padding: 14 },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 },
  title: { fontSize: 16, fontWeight: '700', color: colors.text },
  actions: { flexDirection: 'row', gap: 8 },
});
