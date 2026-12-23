import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';

import { requestPasswordReset } from '@/api/auth';
import { getErrorMessage, getFieldErrors } from '@/api/errors';
import { Button } from '@/components/Button';
import { Input } from '@/components/Input';
import { Screen } from '@/components/Screen';
import { colors, spacing, typography } from '@/theme';

export default function ForgotPasswordScreen() {
  const params = useLocalSearchParams<{ email?: string }>();
  const [email, setEmail] = useState(params.email ?? '');
  const [sent, setSent] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function handleSubmit() {
    setSubmitting(true);
    setError(null);

    try {
      await requestPasswordReset(email.trim().toLowerCase());
      setSent(true);
    } catch (e) {
      setError(getFieldErrors(e).email ?? getErrorMessage(e));
    } finally {
      setSubmitting(false);
    }
  }

  if (sent) {
    return (
      <Screen scroll safeArea={false}>
        <View style={styles.text}>
          <Text style={typography.heading}>Check your email</Text>
          <Text style={typography.body}>
            If there is an account for {email.trim().toLowerCase()}, we sent a link to choose a new password. It works for one hour.
          </Text>
          <Text style={typography.caption}>Nothing after a few minutes? Look in the spam folder.</Text>
        </View>
        <Button title="Back to sign in" onPress={() => router.back()} />
      </Screen>
    );
  }

  return (
    <Screen scroll safeArea={false}>
      <Text style={[typography.body, styles.text]}>Enter your university email. We send you a link to choose a new password.</Text>
      <Input
        label="University email"
        value={email}
        onChangeText={setEmail}
        error={error ?? undefined}
        autoCapitalize="none"
        autoComplete="email"
        autoCorrect={false}
        keyboardType="email-address"
      />
      <Button title="Send the link" onPress={handleSubmit} loading={submitting} disabled={!email.trim()} />
    </Screen>
  );
}

const styles = StyleSheet.create({
  text: { gap: spacing.sm, marginBottom: spacing.lg, color: colors.text },
});
