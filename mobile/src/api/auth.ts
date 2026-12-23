import { api } from './client';
import { ApiEnvelope, AuthSession, ProfileUpdate, User } from './types';

export async function register(name: string, email: string, password: string): Promise<AuthSession> {
  const { data } = await api.post<ApiEnvelope<AuthSession>>('/auth/register', { name, email, password });

  return data.data;
}

export async function login(email: string, password: string): Promise<AuthSession> {
  const { data } = await api.post<ApiEnvelope<AuthSession>>('/auth/login', { email, password });

  return data.data;
}

export async function logout(): Promise<void> {
  await api.post('/auth/logout');
}

/** Emails a link to choose a new password. The answer is the same whether the account exists or not. */
export async function requestPasswordReset(email: string): Promise<void> {
  await api.post('/auth/password/forgot', { email });
}

export async function fetchCurrentUser(): Promise<User> {
  const { data } = await api.get<ApiEnvelope<User>>('/me');

  return data.data;
}

export async function updateProfile(changes: ProfileUpdate): Promise<User> {
  const { data } = await api.patch<ApiEnvelope<User>>('/me', changes);

  return data.data;
}

export async function resendVerificationEmail(): Promise<void> {
  await api.post('/auth/email/resend');
}
