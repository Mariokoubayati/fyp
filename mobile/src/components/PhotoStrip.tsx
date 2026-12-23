import { Ionicons } from '@expo/vector-icons';
import { Image, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { colors, radius, spacing, typography } from '../theme';

interface PhotoStripProps {
  photos: { key: string; uri: string }[];
  size: number;
  onRemove?: (key: string) => void;
  onAdd?: () => void;
  busy?: boolean;
}

/** Photos side by side. With onAdd and onRemove the student can change them. */
export function PhotoStrip({ photos, size, onRemove, onAdd, busy = false }: PhotoStripProps) {
  const box = { width: size, height: size };

  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row} style={styles.strip}>
      {photos.map((photo, index) => (
        <View key={photo.key}>
          <Image source={{ uri: photo.uri }} style={[styles.photo, box]} accessibilityLabel={`Photo ${index + 1}`} />
          {onRemove ? (
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={`Remove photo ${index + 1}`}
              disabled={busy}
              hitSlop={8}
              onPress={() => onRemove(photo.key)}
              style={styles.remove}
            >
              <Ionicons name="close" size={16} color={colors.onPrimary} />
            </Pressable>
          ) : null}
        </View>
      ))}
      {onAdd ? (
        <Pressable accessibilityRole="button" accessibilityLabel="Add photos" disabled={busy} onPress={onAdd} style={[styles.add, box]}>
          <Ionicons name="camera-outline" size={24} color={colors.primary} />
          <Text style={styles.addText}>{busy ? 'Working…' : 'Add photos'}</Text>
        </Pressable>
      ) : null}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  strip: { flexGrow: 0, marginBottom: spacing.md },
  row: { gap: spacing.sm },
  photo: { borderRadius: radius.md, backgroundColor: colors.border },
  remove: {
    position: 'absolute',
    top: spacing.xs,
    right: spacing.xs,
    width: 26,
    height: 26,
    borderRadius: 13,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: 'rgba(15, 23, 42, 0.7)',
  },
  add: {
    alignItems: 'center',
    justifyContent: 'center',
    gap: spacing.xs,
    borderRadius: radius.md,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: colors.primary,
  },
  addText: { ...typography.caption, color: colors.primary, fontWeight: '600' },
});
