// Author: Ald1n <https://ald1n.com>
import { Children, isValidElement, useRef, type PropsWithChildren } from 'react';
import { Pressable, ScrollView, StyleSheet, Text, View, type ScrollViewInstance } from 'react-native';
import { spacing, touchTarget, typography, type AppColors } from '@/constants/theme';
import { useAppTheme } from '@/theme/app-theme';

type FilterBarProps = PropsWithChildren<{ scroll?: boolean; activeCount?: number; clearLabel?: string; onClear?: () => void }>;
type FilterChipProps = { label: string; active?: boolean; disabled?: boolean; onPress: () => void };

export function FilterBar({ scroll = false, activeCount = 0, children, clearLabel = 'Očisti', onClear }: FilterBarProps) {
  const { colors: theme } = useAppTheme();
  const styles = createStyles(theme);
  const rail = useRef<ScrollViewInstance>(null);

  return (
    <View style={styles.wrap}>
      {scroll ? (
        <View style={styles.rail}>
          <ScrollView ref={rail} horizontal showsHorizontalScrollIndicator={false} keyboardShouldPersistTaps="handled" contentContainerStyle={styles.track}>
            {Children.toArray(children).map((child, index) => {
              const active = isValidElement<{ active?: boolean }>(child) && child.props.active === true;
              return (
                <View
                  key={isValidElement(child) ? child.key : index}
                  // Brings the initially selected chip into view; no animation, so reduce motion needs no branch.
                  onLayout={active ? (event) => rail.current?.scrollTo({ x: Math.max(0, event.nativeEvent.layout.x - spacing.xl), animated: false }) : undefined}
                >
                  {child}
                </View>
              );
            })}
          </ScrollView>
        </View>
      ) : (
        <View style={styles.chips}>{children}</View>
      )}
      {onClear && activeCount > 0 ? (
        <Pressable accessibilityRole="button" onPress={onClear} style={({ pressed }) => [styles.clear, pressed ? styles.pressed : null]}>
          <Text style={styles.clearText}>{clearLabel} ({activeCount})</Text>
        </Pressable>
      ) : null}
    </View>
  );
}

export function FilterChip({ label, active = false, disabled = false, onPress }: FilterChipProps) {
  const { colors: theme } = useAppTheme();
  const styles = createStyles(theme);
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: active, disabled }}
      disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [styles.chip, active ? styles.active : null, disabled ? styles.disabled : null, pressed ? styles.pressed : null]}
    >
      <Text numberOfLines={2} ellipsizeMode="tail" style={[styles.chipText, active ? styles.activeText : null]}>{label}</Text>
    </Pressable>
  );
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    wrap: { gap: spacing.sm },
    chips: { flexDirection: 'row', flexWrap: 'wrap', gap: spacing.sm },
    rail: { borderRadius: 999, borderWidth: 1, borderColor: theme.line, backgroundColor: theme.surface, overflow: 'hidden' },
    track: { gap: spacing.xs, padding: spacing.xs },
    chip: { minHeight: touchTarget, minWidth: touchTarget, maxWidth: '100%', flexShrink: 0, alignItems: 'center', justifyContent: 'center', paddingHorizontal: spacing.lg, paddingVertical: spacing.sm, borderRadius: 999, borderWidth: 1, borderColor: theme.line, backgroundColor: theme.surfaceContainer },
    active: { borderColor: theme.primary, backgroundColor: theme.primary },
    chipText: { ...typography.label, color: theme.ink },
    activeText: { color: theme.onPrimary, fontWeight: '800' },
    clear: { alignSelf: 'flex-start', minHeight: touchTarget, justifyContent: 'center' },
    clearText: { ...typography.small, color: theme.primary, fontWeight: '700' },
    disabled: { opacity: 0.45 },
    pressed: { opacity: 0.72 },
  });
}
