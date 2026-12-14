import { appEnv } from '@/shared/config/env';
import { ApiError, createHttpClient, type HttpAuthMode, type HttpClient } from '@/shared/http';
import type { AuthSession } from './types';

const SESSION_STORAGE_KEY = 'sysell.auth.session';
let memorySession: AuthSession | null = null;

function canUseSessionStorage(): boolean {
  try {
    return typeof globalThis.sessionStorage !== 'undefined';
  } catch {
    return false;
  }
}

export function saveAuthSession(session: AuthSession): void {
  memorySession = session;
  if (canUseSessionStorage()) {
    globalThis.sessionStorage.setItem(SESSION_STORAGE_KEY, JSON.stringify(session));
  }
}

export function loadAuthSession(): AuthSession | null {
  if (memorySession) {
    return memorySession;
  }
  if (!canUseSessionStorage()) {
    return null;
  }

  const raw = globalThis.sessionStorage.getItem(SESSION_STORAGE_KEY);
  if (!raw) {
    return null;
  }

  try {
    const parsed = JSON.parse(raw) as AuthSession;
    if (!parsed || typeof parsed !== 'object' || !parsed.usuario?.username) {
      return null;
    }
    memorySession = parsed;
    return parsed;
  } catch {
    return null;
  }
}

export function clearAuthSession(): void {
  memorySession = null;
  if (canUseSessionStorage()) {
    globalThis.sessionStorage.removeItem(SESSION_STORAGE_KEY);
  }
}

export function getStoredAccessToken(): string | null {
  const session = loadAuthSession();
  if (!session || session.clientMode !== 'pos_token') {
    return null;
  }
  return session.token;
}

export interface AuthHttpClientOptions {
  baseUrl?: string;
  onUnauthorized?: (error: ApiError) => void;
  fetchImpl?: typeof fetch;
}

/**
 * Crea un cliente HTTP configurado para el modo Sanctum seleccionado (`spa_cookie` o `pos_token`).
 */
export function createAuthHttpClient(
  mode: HttpAuthMode = 'spa_cookie',
  options: AuthHttpClientOptions = {},
): HttpClient {
  return createHttpClient({
    baseUrl: options.baseUrl ?? appEnv.apiBaseUrl,
    authMode: mode,
    getAccessToken: getStoredAccessToken,
    onUnauthorized: options.onUnauthorized,
    fetchImpl: options.fetchImpl,
  });
}
