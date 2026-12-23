import { useIsFocused } from 'expo-router';
import { useEffect } from 'react';

/**
 * Runs an effect every time the screen becomes visible, and its clean-up when it stops being visible.
 *
 * Same use as Expo Router's useFocusEffect (wrap the effect in useCallback). That hook waits for a
 * "focus" event, which Expo Router 58 does not send to the first screen after signing in: Home then
 * showed a spinner forever. This one reads the current state instead, so no event can be missed.
 */
export function useScreenFocus(effect: () => void | (() => void)): void {
  const isFocused = useIsFocused();

  useEffect(() => (isFocused ? effect() : undefined), [isFocused, effect]);
}
