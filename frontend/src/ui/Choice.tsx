import { Pressable, StyleSheet, Text, View } from 'react-native';

import { colors } from './theme';

type Props<T extends string | number | null> = {
  label?: string;
  value: T;
  options: { value: T; label: string }[];
  onChange: (value: T) => void;
};

/** A row of options where one is picked. Stands in for the web system's drop-downs, which need no typing on a tablet. */
export function Choice<T extends string | number | null>({ label, value, options, onChange }: Props<T>) {
  return (
    <View>
      {label ? <Text style={styles.label}>{label}</Text> : null}
      <View style={styles.options}>
        {options.map((option) => {
          const selected = option.value === value;
          return (
            <Pressable key={String(option.value)} accessibilityRole="radio" accessibilityState={{ selected }}
              onPress={() => onChange(option.value)} style={[styles.option, selected && styles.selected]}>
              <Text style={[styles.text, selected && { color: '#fff' }]}>{option.label}</Text>
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  label: { fontSize: 14, fontWeight: '500', color: colors.text, marginBottom: 6 },
  options: { flexDirection: 'row', flexWrap: 'wrap', borderWidth: 1, borderColor: colors.border, borderRadius: 8, overflow: 'hidden', alignSelf: 'flex-start' },
  option: { paddingVertical: 10, paddingHorizontal: 14, backgroundColor: colors.inputBg },
  selected: { backgroundColor: colors.primary },
  text: { fontSize: 14, fontWeight: '600', color: colors.text },
});
