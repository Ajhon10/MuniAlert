import { Capacitor } from '@capacitor/core';
import { requestStepUp, type MfaChallenge } from './accountSecurity';
import type { User } from '../types';
import { API_SERVER_URL as base } from '../config/api';
import { readSessionToken, saveSessionToken, clearSessionToken } from './sessionStore';
import { prepareServerValidation } from './feedback';
import { connectionFailure } from './connection';
export const native = Capacitor.isNativePlatform();
let sessionGeneration = 0;
export async function clearToken() { sessionGeneration++; await clearSessionToken(); }
export async function csrf() { if (!native) await api<void>('/sanctum/csrf-cookie'); }
async function request(path: string, options: RequestInit = {}): Promise<Response> {
  if (!navigator.onLine) throw new Error(connectionFailure());
  let response: Response;
  const generation = sessionGeneration;
  const token = await readSessionToken();
  const xsrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11);
  try { response = await fetch(`${base}${path}`, { ...options, credentials: native ? 'omit' : 'include', signal: options.signal || AbortSignal.timeout(30000), headers: { Accept: 'application/json', ...(options.body && !(options.body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}), ...(token ? { Authorization: `Bearer ${token}` } : {}), ...(!native && xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {}), ...options.headers } }); }
  catch (error) {
    if (options.signal?.aborted) throw error;
    throw new Error(connectionFailure(error));
  }
  if (response.status >= 500) connectionFailure(undefined, response.status);
  if (response.status === 401 && generation === sessionGeneration) {
    try { await clearToken(); }
    finally { window.dispatchEvent(new Event('session-expired')); }
  }
  return response;
}
export async function apiBlob(path: string, signal?: AbortSignal): Promise<Blob> {
  if (!/^\/api\/reports\/[a-f0-9-]+\/photos\/[a-f0-9-]+$/.test(path)) throw new Error('Invalid private evidence link.');
  const response = await request(path, { signal });
  if (!response.ok) throw new Error('This evidence is unavailable or you do not have permission to view it.');
  if (!response.headers.get('Content-Type')?.startsWith('image/')) throw new Error('The evidence server returned an invalid image.');
  return response.blob();
}
export async function identityBlob(path: string): Promise<Blob> {
  if (!/^\/api\/admin\/identities\/[a-f0-9-]{36}\/image$/.test(path)) throw new Error('Invalid identity image link.');
  const response = await request(path);
  if (!response.ok) {
    const data = await response.json().catch(() => null);
    throw new Error(data?.message || 'The identity image is unavailable.');
  }
  if (!response.headers.get('Content-Type')?.startsWith('image/webp')) throw new Error('Invalid identity image response.');
  return response.blob();
}
export async function statisticsExport(path: string): Promise<Blob> {
  if (!/^\/api\/admin\/analytics\/export\/(pdf|docx|xlsx)\?/.test(path)) throw new Error('Invalid statistics export.');
  const response = await request(path);
  if (!response.ok) {
    const data = await response.json().catch(() => null);
    throw new Error(data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message || 'The export could not be prepared. Please try again.');
  }
  const type = response.headers.get('Content-Type') || '';
  if (!/application\/(pdf|vnd\.openxmlformats-officedocument\.(wordprocessingml\.document|spreadsheetml\.sheet))/.test(type)) throw new Error('The server returned an invalid export file.');
  return response.blob();
}
export class ApiHttpError extends Error {
  constructor(message: string, readonly status: number) { super(message); }
}

export class ApiValidationError extends Error {
  constructor(message: string, readonly fields: Record<string, string[]>) { super(message); }
}

export async function api<T>(path: string, options: RequestInit = {}, steppedUp = false): Promise<T> {
  const response = await request(path, options);
  if (response.status === 204 && response.ok) return undefined as T;
  let data;
  try { data = await response.json(); }
  catch { throw new Error('The municipal server returned an invalid response. Please retry or contact the administrator.'); }
  if (response.status === 428 && data?.reauthentication_required && !steppedUp) {
    await requestStepUp(data);
    return api<T>(path, options, true);
  }
  if (!response.ok) {
    if (response.status === 403 && data?.account_verification_required) window.dispatchEvent(new CustomEvent('account-verification-required', { detail: data }));
    const details = data?.errors ? Object.values(data.errors).flat().join(' ') : data?.message;
    const message = response.status === 419 ? 'Your session expired. Reload the page and sign in again.'
      : response.status >= 500 ? `${connectionFailure(undefined, response.status)}${details ? ` ${details}` : ''}`
        : details || `Request failed (${response.status}).`;
    if (data?.errors) {
      prepareServerValidation(message, data.errors);
      throw new ApiValidationError(message, data.errors);
    }
    throw new ApiHttpError(message, response.status);
  }
  return data as T;
}
export async function authenticate(register: boolean, values: { email: string; password: string; name?: string; accepted?: boolean; policy_version?: string }) {
  await csrf();
  const result = await api<({ user: User; token?: string }) | MfaChallenge>(`${native ? '/api' : ''}/auth/${register ? 'register' : 'login'}`, { method: 'POST', body: JSON.stringify(values) });
  if ('mfa_required' in result) return result;
  return acceptSession(result);
}
export async function acceptSession(result: { user: User; token?: string }) {
  sessionGeneration++;
  if (native && result.token) {
    try { await saveSessionToken(result.token); }
    catch (error) {
      // Revoke a freshly issued credential if the OS vault cannot retain it.
      await revokeIssuedToken(result.token);
      throw error;
    }
  }
  return result.user;
}
export async function revokeIssuedToken(token: string) {
  await fetch(`${base}/api/auth/logout`, { method: 'POST', credentials: 'omit', signal: AbortSignal.timeout(10000), headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } }).catch(() => {});
}
