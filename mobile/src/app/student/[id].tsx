import { useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { StyleSheet, Text } from 'react-native';

import { getErrorMessage } from '@/api/errors';
import { unblockStudent } from '@/api/messaging';
import { fetchStudent, vouchFor, withdrawVouch } from '@/api/students';
import { StudentProfile } from '@/api/types';
import { BadgeGrid } from '@/components/BadgeGrid';
import { Button } from '@/components/Button';
import { Card } from '@/components/Card';
import { Loading } from '@/components/Loading';
import { MessageButton } from '@/components/MessageButton';
import { TagList } from '@/components/TagList';
import { Screen } from '@/components/Screen';
import { useAuth } from '@/context/AuthContext';
import { TIER_LABELS } from '@/lib/loans';
import { colors, spacing, typography } from '@/theme';

export default function StudentScreen() {
  const { user } = useAuth();
  const { id } = useLocalSearchParams<{ id: string }>();
  const studentId = Number(id);
  const [student, setStudent] = useState<StudentProfile | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    fetchStudent(studentId)
      .then(setStudent)
      .catch((e) => setError(getErrorMessage(e)));
  }, [studentId]);

  const run = useCallback(
    async (action: () => Promise<void>) => {
      setBusy(true);
      setError(null);

      try {
        await action();
        setStudent(await fetchStudent(studentId));
      } catch (e) {
        setError(getErrorMessage(e));
      } finally {
        setBusy(false);
      }
    },
    [studentId],
  );

  if (!student) {
    return error ? (
      <Screen>
        <Text style={styles.error}>{error}</Text>
      </Screen>
    ) : (
      <Loading />
    );
  }

  const details = [student.major, student.study_year ? `Year ${student.study_year}` : null].filter(Boolean).join(' · ');

  return (
    <Screen scroll safeArea={false}>
      <Card style={styles.card}>
        <Text style={typography.title}>{student.name}</Text>
        {details ? <Text style={typography.caption}>{details}</Text> : null}
        {student.bio ? <Text style={typography.body}>{student.bio}</Text> : null}
        <TagList tags={student.interests} words={student.skills} />
        <Text style={styles.trust}>
          Trust {student.trust.score} · {TIER_LABELS[student.trust.tier]}
        </Text>
        <Text style={typography.caption}>
          {student.vouch_count} {student.vouch_count === 1 ? 'vouch' : 'vouches'} from classmates
        </Text>
      </Card>

      {student.badges.length > 0 ? (
        <Card style={styles.card}>
          <Text style={typography.heading}>Badges</Text>
          <BadgeGrid badges={student.badges} />
        </Card>
      ) : null}

      {error ? <Text style={styles.error}>{error}</Text> : null}

      {student.blocked_by_me ? (
        <Card style={styles.card}>
          <Text style={typography.body}>You blocked {student.name}. Neither of you can send messages.</Text>
          <Button title="Unblock" variant="secondary" onPress={() => run(() => unblockStudent(student.id))} loading={busy} />
        </Card>
      ) : null}

      {student.id !== user?.id && !student.blocked_by_me ? <MessageButton userId={student.id} title={`Message ${student.name}`} /> : null}

      <Button
        title={student.vouched_by_me ? 'Withdraw my vouch' : 'Vouch for this student'}
        variant={student.vouched_by_me ? 'secondary' : 'primary'}
        onPress={() => run(() => (student.vouched_by_me ? withdrawVouch(student.id) : vouchFor(student.id)))}
        loading={busy}
      />
      <Text style={[typography.caption, styles.note]}>Only vouch for classmates you personally know and would trust.</Text>
    </Screen>
  );
}

const styles = StyleSheet.create({
  card: { gap: spacing.sm, marginBottom: spacing.md },
  trust: { ...typography.heading, color: colors.primary },
  note: { marginTop: spacing.sm },
  error: { ...typography.caption, color: colors.danger, marginBottom: spacing.md },
});
