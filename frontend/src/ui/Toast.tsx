import { createContext, use, useRef, useState, type ReactNode } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { colors } from './theme';
import { useLayout } from './useLayout';

type Kind = 'success' | 'error' | 'warning';
type Show = (message: string, kind?: Kind) => void;

const ToastContext = createContext<Show>(() => {});

/** Small top-right message that closes itself, like the web system's toasts. */
export function ToastProvider({ children }: { children: ReactNode }) {
  const [toast, setToast] = useState<{ message: string; kind: Kind } | null>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  // On a narrow screen the top corner holds the status and Log Out, and the bottom holds the total and
  // Confirm, so the message sits just under the two-row top bar.
  const { isNarrow } = useLayout();

  const show: Show = (message, kind = 'success') => {
    if (timer.current) clearTimeout(timer.current);
    setToast({ message, kind });
    timer.current = setTimeout(() => setToast(null), 3000);
  };

  return (
    <ToastContext value={show}>
      {children}
      {toast ? (
        <View pointerEvents="none" accessibilityLiveRegion="polite" style={[styles.toast, isNarrow ? styles.underBar : styles.top, { borderLeftColor: colors[toast.kind === 'error' ? 'danger' : toast.kind] }]}>
          <Text style={styles.text}>{toast.message}</Text>
        </View>
      ) : null}
    </ToastContext>
  );
}

export const useToast = () => use(ToastContext);

const styles = StyleSheet.create({
  toast: {
    position: 'absolute', maxWidth: 380, backgroundColor: '#fff', borderRadius: 8,
    borderLeftWidth: 6, paddingHorizontal: 16, paddingVertical: 14, elevation: 6,
    shadowColor: '#000', shadowOpacity: 0.2, shadowRadius: 8, shadowOffset: { width: 0, height: 2 },
  },
  top: { top: 12, right: 12 },
  underBar: { top: 104, left: 12, right: 12, alignSelf: 'center' },
  text: { fontSize: 15, fontWeight: '600', color: colors.text },
});
