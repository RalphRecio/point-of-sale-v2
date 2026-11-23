import { type ReactNode } from 'react';
import { KeyboardAvoidingView, Modal, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';

import { Button } from './Button';
import { colors } from './theme';

type Props = {
  visible: boolean;
  title: string;
  onClose: () => void;
  children: ReactNode;
  width?: number;
  /** False when the content has its own scrolling list. */
  scroll?: boolean;
};

export function Dialog({ visible, title, onClose, children, width = 520, scroll = true }: Props) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <KeyboardAvoidingView style={styles.backdrop} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={[styles.card, { maxWidth: width }]}>
          <Text style={styles.title}>{title}</Text>
          {scroll ? <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={styles.content}>{children}</ScrollView> : children}
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

type ConfirmProps = {
  visible: boolean;
  title: string;
  message: string;
  confirmLabel?: string;
  cancelLabel?: string;
  loading?: boolean;
  onConfirm: () => void;
  onCancel: () => void;
};

export function ConfirmDialog({ visible, title, message, confirmLabel = 'Confirm', cancelLabel = 'Cancel', loading, onConfirm, onCancel }: ConfirmProps) {
  return (
    <Dialog visible={visible} title={title} onClose={onCancel} width={440}>
      <Text style={styles.message}>{message}</Text>
      <View style={styles.actions}>
        <Button title={cancelLabel} variant="gray" onPress={onCancel} disabled={loading} />
        <Button title={confirmLabel} onPress={onConfirm} loading={loading} />
      </View>
    </Dialog>
  );
}

export const dialogStyles = StyleSheet.create({
  actions: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'flex-end', gap: 8, marginTop: 16 },
});

const styles = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.5)', alignItems: 'center', justifyContent: 'center', padding: 12 },
  content: { flexGrow: 1 },
  card: { width: '100%', maxHeight: '90%', backgroundColor: colors.card, borderRadius: 10, padding: 20 },
  title: { fontSize: 20, fontWeight: '700', color: colors.text, marginBottom: 12 },
  message: { fontSize: 16, color: colors.text },
  actions: dialogStyles.actions,
});
