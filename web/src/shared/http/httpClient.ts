import { appEnv } from '@/shared/config/env';
import type { ApiErrorEnvelope } from '@/shared/types/api';
import { ApiError } from './ApiError';

export type HttpAuthMode = 'spa_cookie' | 'pos_token';
export type QueryParamValue = string | number | boolean | null | undefined;

export interface HttpClientOptions {
  baseUrl?: string;
  authMode?: HttpAuthMode;
  getAccessToken?: () => string | null;
  onUnauthorized?: (error: ApiError) => void;
  timeoutMs?: number;
  fetchImpl?: typeof fetch;
}

export interface RequestOptions {
  params?: Record<string, QueryParamValue>;
  headers?: Record<string, string>;
  authMode?: HttpAuthMode;
  signal?: AbortSignal;
  timeoutMs?: number;
}

export interface HttpClient {
  request<T>(
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    path: string,
    body?: unknown,
    options?: RequestOptions,
  ): Promise<T>;
  get<T>(path: string, options?: RequestOptions): Promise<T>;
  post<T>(path: string, body?: unknown, options?: RequestOptions): Promise<T>;
  put<T>(path: string, body?: unknown, options?: RequestOptions): Promise<T>;
  patch<T>(path: string, body?: unknown, options?: RequestOptions): Promise<T>;
  delete<T>(path: string, options?: RequestOptions): Promise<T>;
}

const DEFAULT_TIMEOUT_MS = 15_000;
let fallbackSeq = 0;

function generateRequestId(): string {
  if (
    typeof globalThis.crypto !== 'undefined' &&
    typeof globalThis.crypto.randomUUID === 'function'
  ) {
    return globalThis.crypto.randomUUID();
  }
  fallbackSeq += 1;
  return `req-${Date.now().toString(36)}-${fallbackSeq}`;
}

function buildUrl(baseUrl: string, path: string, params?: Record<string, QueryParamValue>): string {
  const cleanBase = baseUrl.replace(/\/+$/, '');
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const fullPath = `${cleanBase}${cleanPath}`;

  if (!params) {
    return fullPath;
  }

  const search = new URLSearchParams();
  for (const [key, rawValue] of Object.entries(params)) {
    if (rawValue === null || rawValue === undefined || rawValue === '') {
      continue;
    }
    search.set(key, String(rawValue));
  }

  const qs = search.toString();
  return qs ? `${fullPath}?${qs}` : fullPath;
}

async function parseJsonSafely(response: Response): Promise<unknown> {
  const text = await response.text();
  if (!text) {
    return null;
  }
  try {
    return JSON.parse(text) as unknown;
  } catch {
    return null;
  }
}

function isErrorEnvelope(payload: unknown): payload is ApiErrorEnvelope {
  return typeof payload === 'object' && payload !== null && 'message' in payload;
}

/**
 * Crea un cliente HTTP tipado con soporte dual Sanctum (`spa_cookie` / `pos_token`),
 * propagación de `X-Request-Id`, timeout y errores estructurados `ApiError`.
 */
export function createHttpClient(options: HttpClientOptions = {}): HttpClient {
  const {
    baseUrl = appEnv.apiBaseUrl,
    authMode: defaultAuthMode = 'spa_cookie',
    getAccessToken,
    onUnauthorized,
    timeoutMs: defaultTimeoutMs = DEFAULT_TIMEOUT_MS,
    fetchImpl = globalThis.fetch,
  } = options;

  async function request<T>(
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    path: string,
    body?: unknown,
    reqOptions: RequestOptions = {},
  ): Promise<T> {
    const requestId = reqOptions.headers?.['X-Request-Id'] ?? generateRequestId();
    const authMode = reqOptions.authMode ?? defaultAuthMode;
    const timeoutMs = reqOptions.timeoutMs ?? defaultTimeoutMs;
    const url = buildUrl(baseUrl, path, reqOptions.params);

    const headers: Record<string, string> = {
      Accept: 'application/json',
      'X-Request-Id': requestId,
      ...reqOptions.headers,
    };

    if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
    }

    if (authMode === 'pos_token') {
      const token = getAccessToken?.()?.trim();
      if (token) {
        headers.Authorization = `Bearer ${token}`;
      }
    }

    const controller = new AbortController();
    const abortFromParent = () => controller.abort(reqOptions.signal?.reason);
    if (reqOptions.signal) {
      if (reqOptions.signal.aborted) {
        controller.abort(reqOptions.signal.reason);
      } else {
        reqOptions.signal.addEventListener('abort', abortFromParent, { once: true });
      }
    }

    const timer = globalThis.setTimeout(() => controller.abort(), timeoutMs);

    try {
      const response = await fetchImpl(url, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
        credentials: authMode === 'spa_cookie' ? 'include' : 'same-origin',
        signal: controller.signal,
      });

      const payload = await parseJsonSafely(response);

      if (!response.ok) {
        const envelope = isErrorEnvelope(payload) ? payload : null;
        const bodyRecord =
          typeof payload === 'object' && payload !== null
            ? (payload as Record<string, unknown>)
            : null;
        const bodyRequestId =
          typeof bodyRecord?.request_id === 'string' ? bodyRecord.request_id : null;
        const apiError = new ApiError({
          message: envelope?.message ?? `Error HTTP ${response.status}`,
          status: response.status,
          requestId:
            envelope?.request_id ??
            bodyRequestId ??
            response.headers.get('X-Request-Id') ??
            requestId,
          errors: envelope?.errors ?? null,
        });
        if (response.status === 401) {
          onUnauthorized?.(apiError);
        }
        throw apiError;
      }

      if (response.status === 204 || payload === null) {
        return undefined as T;
      }

      return payload as T;
    } catch (error) {
      if (error instanceof ApiError) {
        throw error;
      }
      throw new ApiError({
        message:
          error instanceof Error ? error.message : 'Error de red al conectar con el servidor.',
        status: 0,
        requestId,
        isNetworkError: true,
      });
    } finally {
      globalThis.clearTimeout(timer);
      reqOptions.signal?.removeEventListener('abort', abortFromParent);
    }
  }

  return {
    request,
    get: <T>(path: string, reqOptions?: RequestOptions) =>
      request<T>('GET', path, undefined, reqOptions),
    post: <T>(path: string, body?: unknown, reqOptions?: RequestOptions) =>
      request<T>('POST', path, body, reqOptions),
    put: <T>(path: string, body?: unknown, reqOptions?: RequestOptions) =>
      request<T>('PUT', path, body, reqOptions),
    patch: <T>(path: string, body?: unknown, reqOptions?: RequestOptions) =>
      request<T>('PATCH', path, body, reqOptions),
    delete: <T>(path: string, reqOptions?: RequestOptions) =>
      request<T>('DELETE', path, undefined, reqOptions),
  };
}

export const httpClient = createHttpClient({ baseUrl: appEnv.apiBaseUrl });
