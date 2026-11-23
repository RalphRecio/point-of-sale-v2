import { StyleSheet, Text, TextInput, View, type StyleProp, type TextInputProps, type ViewStyle } from 'react-native';

import { colors } from './theme';

type Props = TextInputProps & { label?: string; error?: string; containerStyle?: StyleProp<ViewStyle> };

export function Field({ label, error, containerStyle, style, ...input }: Props) {
  return (
    <View style={containerStyle}>
      {label ? <Text style={styles.label}>{label}</Text> : null}
      <TextInput
        accessibilityLabel={label ?? input.placeholder}
        placeholderTextColor={colors.muted}
        autoCapitalize="none"
        autoCorrect={false}
        {...input}
        style={[styles.input, !!error && { borderColor: colors.danger }, style]}
      />
      {error ? <Text style={styles.error}>{error}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  label: { fontSize: 14, fontWeight: '500', color: colors.text, marginBottom: 6 },
  input: {
    borderWidth: 1, borderColor: colors.border, borderRadius: 8, backgroundColor: colors.inputBg,
    paddingHorizontal: 10, paddingVertical: 9, fontSize: 16, color: colors.text,
  },
  error: { color: colors.danger, fontSize: 13, marginTop: 4 },
});
