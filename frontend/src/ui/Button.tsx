import { ActivityIndicator, Pressable, StyleSheet, Text, type StyleProp, type ViewStyle } from 'react-native';

import { colors } from './theme';

type Props = {
  title: string;
  onPress: () => void;
  variant?: 'primary' | 'danger' | 'gray' | 'outline';
  size?: 'sm' | 'md' | 'lg';
  disabled?: boolean;
  loading?: boolean;
  style?: StyleProp<ViewStyle>;
};

export function Button({ title, onPress, variant = 'primary', size = 'md', disabled, loading, style }: Props) {
  const outline = variant === 'outline';
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={title}
      disabled={disabled || loading}
      onPress={onPress}
      style={({ pressed }) => [
        styles.base,
        styles[size],
        { backgroundColor: outline ? colors.card : colors[variant] },
        outline && styles.outline,
        (pressed || disabled || loading) && styles.dim,
        style,
      ]}>
      {loading ? (
        <ActivityIndicator color={outline ? colors.text : '#fff'} />
      ) : (
        <Text style={[styles.text, size === 'lg' && styles.textLg, size === 'sm' && styles.textSm, outline && { color: colors.text }]}>
          {title}
        </Text>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  base: { borderRadius: 8, alignItems: 'center', justifyContent: 'center' },
  sm: { paddingHorizontal: 10, paddingVertical: 6 },
  md: { paddingHorizontal: 16, paddingVertical: 10 },
  lg: { paddingHorizontal: 16, paddingVertical: 14 },
  outline: { borderWidth: 1, borderColor: '#9ca3af' },
  dim: { opacity: 0.6 },
  text: { color: '#fff', fontWeight: '600', fontSize: 15 },
  textSm: { fontSize: 13 },
  textLg: { fontSize: 24, fontWeight: '700' },
});
