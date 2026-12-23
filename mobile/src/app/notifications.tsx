import { router } from 'expo-router';
import { useCallback, useState } from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';

import { getErrorMessage } from '@/api/errors';
import { AppNotification, fetchNotifications, markNotificationsRead } from '@/api/messaging';
import { EmptyState } from '@/components/EmptyState';
import { Loading } from '@/components/Loading';
import { useScreenFocus } from '@/hooks/useScreenFocus';
import { formatDateTime } from '@/lib/format';
import { colors, radius, spacing, typography } from '@/theme';

function describe(n: AppNotification): { title: string; body: string } {
  const amount = n.data.amount !== undefined ? `$${n.data.amount}` : 'Your loan';
  switch (n.type) {
    case 'message':
      return { title: `Message from ${n.data.sender?.name ?? 'a student'}`, body: n.data.preview ?? '' };
    case 'loan_accepted':
      return { title: `${n.data.other?.name ?? 'A lender'} accepted your loan request`, body: `${amount} · confirm when the cash is handed over` };
    case 'loan_due_soon':
      return { title: `${amount} is due soon`, body: n.data.due_date ? `Due on ${n.data.due_date}` : '' };
    case 'loan_overdue':
      return { title: `${amount} is overdue`, body: 'Repay as soon as you can. Late loans lower your trust score.' };
    case 'event_starting_soon':
      return {
        title: `${n.data.title ?? 'An event'} is coming up`,
        body: [n.data.starts_at ? formatDateTime(n.data.starts_at) : null, n.data.location].filter(Boolean).join(' · '),
      };
    case 'event_cancelled':
      return { title: `${n.data.title ?? 'An event'} was cancelled`, body: n.data.starts_at ? `It was planned for ${formatDateTime(n.data.starts_at)}` : '' };
    case 'project_join_requested':
      return { title: `${n.data.other?.name ?? 'A student'} wants to join ${n.data.title ?? 'your project'}`, body: 'Open the project to accept or decline.' };
    case 'project_request_accepted':
      return { title: `You are on the team for ${n.data.title ?? 'a project'}`, body: `${n.data.other?.name ?? 'The owner'} accepted your request.` };
    case 'project_request_declined':
      return { title: `Your request to join ${n.data.title ?? 'a project'} was declined`, body: 'Have a look at other projects that need your skills.' };
    case 'project_team_full':
      return { title: `The team for ${n.data.title ?? 'a project'} is full`, body: 'Your request was removed. You can ask again if a spot opens.' };
    case 'badge_earned':
      return { title: `You earned a badge: ${n.data.title ?? 'new badge'}`, body: 'See all your badges in My activity.' };
    case 'project_deleted':
      return { title: `${n.data.title ?? 'A project'} was deleted`, body: `${n.data.other?.name ?? 'The owner'} removed this project.` };
  }
}

function open(n: AppNotification) {
  if (n.type === 'message' && n.data.conversation_id) {
    router.push({
      pathname: '/messages/[id]',
      params: { id: String(n.data.conversation_id), name: n.data.sender?.name ?? '', userId: String(n.data.sender?.id ?? '') },
    });
  } else if (n.data.loan_id) {
    router.push(`/loan/${n.data.loan_id}`);
  } else if (n.data.event_id) {
    router.push(`/event/${n.data.event_id}`);
  } else if (n.data.project_id) {
    router.push(`/project/${n.data.project_id}`);
  } else if (n.type === 'badge_earned') {
    router.push('/activity');
  }
}

export default function Notifications() {
  const [items, setItems] = useState<AppNotification[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  // Opening the list counts as seeing everything in it.
  useScreenFocus(
    useCallback(() => {
      let active = true;
      fetchNotifications()
        .then(({ items: list, unread }) => {
          if (!active) return;
          setItems(list);
          if (unread > 0) markNotificationsRead().catch(() => undefined);
        })
        .catch((e) => active && setError(getErrorMessage(e)));
      return () => {
        active = false;
      };
    }, []),
  );

  if (items === null && !error) {
    return <Loading />;
  }

  return (
    <FlatList
      style={styles.list}
      contentContainerStyle={styles.content}
      data={items ?? []}
      keyExtractor={(n) => n.id}
      ListHeaderComponent={error ? <Text style={styles.error}>{error}</Text> : undefined}
      ListEmptyComponent={
        <EmptyState icon="notifications-outline" title="Nothing new" message="Messages, loan updates, event reminders and project requests will show up here." />
      }
      renderItem={({ item }) => {
        const { title, body } = describe(item);
        return (
          <Pressable style={[styles.row, !item.read_at && styles.unread]} onPress={() => open(item)}>
            <View style={styles.text}>
              <Text style={[typography.body, !item.read_at && styles.bold]}>{title}</Text>
              {body ? <Text style={typography.caption}>{body}</Text> : null}
            </View>
            <Text style={typography.caption}>{new Date(item.created_at).toLocaleDateString()}</Text>
          </Pressable>
        );
      }}
    />
  );
}

const styles = StyleSheet.create({
  list: { flex: 1, backgroundColor: colors.background },
  content: { padding: spacing.md, gap: spacing.sm, flexGrow: 1 },
  row: {
    flexDirection: 'row',
    gap: spacing.md,
    padding: spacing.md,
    backgroundColor: colors.surface,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.border,
  },
  unread: { borderColor: colors.primary },
  text: { flex: 1, gap: 2 },
  bold: { fontWeight: '700' },
  error: { ...typography.caption, color: colors.danger, marginBottom: spacing.sm },
});
