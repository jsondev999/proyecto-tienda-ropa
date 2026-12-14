import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiError } from '@/shared/http';
import { loginUsuario, logoutUsuario, mapAuthErrorMessage } from './authApi';
import {
  clearAuthSession,
  createAuthHttpClient,
  getStoredAccessToken,
  loadAuthSession,
  saveAuthSession,
} from './authSession';

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });
}

describe('authApi & authSession', () => {
  beforeEach(() => {
    clearAuthSession();
  });

  it('autentica en modo spa_cookie usando credentials include sin Bearer', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(
      jsonResponse({
        request_id: 'req-1',
        data: {
          token: null,
          expires_in_seconds: 28800,
          client_mode: 'spa_cookie',
          usuario: {
            id: 1,
            local_id: 1,
            nombre_completo: 'Administrador General',
            username: 'admin',
            rol: 'ADMINISTRADOR',
            bloqueado: false,
            activo: true,
          },
        },
        message: 'Acceso concedido.',
        errors: null,
      }),
    );

    const client = createAuthHttpClient('spa_cookie', { baseUrl: '/api/v1', fetchImpl: fetchMock });
    const res = await loginUsuario(
      { username: '  admin ', password: 'SecretPassword!', client_mode: 'spa_cookie' },
      client,
    );

    expect(res.client_mode).toBe('spa_cookie');
    expect(res.token).toBeNull();
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe('/api/v1/auth/login');
    expect(init?.credentials).toBe('include');
    expect(init?.body).toBe(
      JSON.stringify({ username: 'admin', password: 'SecretPassword!', client_mode: 'spa_cookie' }),
    );
    const headers = init?.headers as Record<string, string>;
    expect(headers.Authorization).toBeUndefined();
  });

  it('guarda sesión pos_token e inyecta Bearer en logoutUsuario', async () => {
    saveAuthSession({
      clientMode: 'pos_token',
      token: 'pat_token_999',
      expiresInSeconds: 28800,
      usuario: {
        id: 2,
        local_id: 1,
        nombre_completo: 'Vendedor 1',
        username: 'vendedor1',
        rol: 'VENDEDOR',
        bloqueado: false,
        activo: true,
      },
    });

    expect(loadAuthSession()?.usuario.username).toBe('vendedor1');
    expect(getStoredAccessToken()).toBe('pat_token_999');

    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(
      jsonResponse({
        request_id: 'req-2',
        data: null,
        message: 'Sesión cerrada y token revocado.',
        errors: null,
      }),
    );

    const client = createAuthHttpClient('pos_token', { baseUrl: '/api/v1', fetchImpl: fetchMock });
    await logoutUsuario('pos_token', client);

    const [, init] = fetchMock.mock.calls[0];
    const headers = init?.headers as Record<string, string>;
    expect(headers.Authorization).toBe('Bearer pat_token_999');
    expect(init?.credentials).toBe('same-origin');
  });

  it('mapea códigos 401/403/422/429 y error de red a mensajes genéricos seguros (RNF-07)', () => {
    expect(mapAuthErrorMessage(new ApiError({ message: 'x', status: 401 }))).toContain(
      'Credenciales inválidas',
    );
    expect(mapAuthErrorMessage(new ApiError({ message: 'x', status: 403 }))).toContain(
      'Cuenta bloqueada',
    );
    expect(mapAuthErrorMessage(new ApiError({ message: 'x', status: 422 }))).toContain(
      'usuario y contraseña válidos',
    );
    expect(mapAuthErrorMessage(new ApiError({ message: 'x', status: 429 }))).toContain(
      'Demasiados intentos',
    );
    expect(
      mapAuthErrorMessage(new ApiError({ message: 'Failed to fetch', status: 0, isNetworkError: true })),
    ).toContain('No se pudo conectar');
    expect(mapAuthErrorMessage(new Error('SQLSTATE detail'))).not.toContain('SQLSTATE');
  });
});
