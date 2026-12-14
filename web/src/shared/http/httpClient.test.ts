import { describe, expect, it, vi } from 'vitest';
import { ApiError } from './ApiError';
import { createHttpClient } from './httpClient';

function jsonResponse(body: unknown, status = 200, headers: Record<string, string> = {}): Response {
  return new Response(body === null ? null : JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  });
}

describe('createHttpClient', () => {
  it('construye query params omitiendo nulos/vacíos y envía X-Request-Id en GET', async () => {
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValue(jsonResponse({ request_id: 'r1', data: [], message: 'ok', errors: null }));
    const client = createHttpClient({ baseUrl: '/api/v1', fetchImpl: fetchMock });

    await client.get('/catalogo', {
      params: { page: 1, pageSize: 20, categoria: null, talla: undefined, color: '' },
    });

    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toBe('/api/v1/catalogo?page=1&pageSize=20');
    expect(init?.method).toBe('GET');
    expect(init?.credentials).toBe('include');
    const headers = init?.headers as Record<string, string>;
    expect(headers['X-Request-Id']).toBeTruthy();
    expect(headers.Accept).toBe('application/json');
  });

  it('inyecta Bearer token en modo pos_token y serializa JSON en POST', async () => {
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValue(
        jsonResponse({ request_id: 'r2', data: { id: 10 }, message: 'Creado', errors: null }, 201),
      );
    const client = createHttpClient({
      baseUrl: '/api/v1',
      authMode: 'pos_token',
      getAccessToken: () => 'tok_pos_123',
      fetchImpl: fetchMock,
    });

    const result = await client.post<{ data: { id: number } }>('/ventas', { descuento: 0 });

    expect(result.data.id).toBe(10);
    const [, init] = fetchMock.mock.calls[0];
    const headers = init?.headers as Record<string, string>;
    expect(headers.Authorization).toBe('Bearer tok_pos_123');
    expect(headers['Content-Type']).toBe('application/json');
    expect(init?.credentials).toBe('same-origin');
    expect(init?.body).toBe('{"descuento":0}');
  });

  it('usa cookies HttpOnly sin cabecera Authorization en modo spa_cookie', async () => {
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValue(
        jsonResponse({ request_id: 'r3', data: null, message: 'OK', errors: null }),
      );
    const client = createHttpClient({
      baseUrl: '/api/v1',
      authMode: 'spa_cookie',
      getAccessToken: () => 'ignored_token',
      fetchImpl: fetchMock,
    });

    await client.post('/auth/login', { username: 'admin', client_mode: 'spa_cookie' });

    const [, init] = fetchMock.mock.calls[0];
    const headers = init?.headers as Record<string, string>;
    expect(headers.Authorization).toBeUndefined();
    expect(init?.credentials).toBe('include');
  });

  it('soporta los métodos PUT, PATCH y DELETE', async () => {
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(jsonResponse({ ok: true }))
      .mockResolvedValueOnce(jsonResponse({ ok: true }))
      .mockResolvedValueOnce(new Response(null, { status: 204 }));
    const client = createHttpClient({ baseUrl: '/api/v1', fetchImpl: fetchMock });

    await client.put('/usuarios/2', { nombre_completo: 'Nuevo Nombre' });
    await client.patch('/usuarios/2/desbloquear');
    const deleted = await client.delete('/productos/9');

    expect(deleted).toBeUndefined();
    expect(fetchMock.mock.calls.map((call) => call[1]?.method)).toEqual(['PUT', 'PATCH', 'DELETE']);
  });

  it('lanza ApiError estructurado para 401/403/409/422 e invoca onUnauthorized en 401', async () => {
    const onUnauthorized = vi.fn();
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(
        jsonResponse(
          { request_id: 'rid-401', data: null, message: 'No autenticado', errors: null },
          401,
        ),
      )
      .mockResolvedValueOnce(
        jsonResponse(
          { request_id: 'rid-403', data: null, message: 'Bloqueado', errors: null },
          403,
        ),
      )
      .mockResolvedValueOnce(
        jsonResponse(
          { request_id: 'rid-409', data: null, message: 'Stock insuficiente', errors: null },
          409,
        ),
      )
      .mockResolvedValueOnce(
        jsonResponse(
          {
            request_id: 'rid-422',
            data: null,
            message: 'Validación',
            errors: { sku: ['Duplicado'] },
          },
          422,
        ),
      );
    const client = createHttpClient({
      baseUrl: '/api/v1',
      onUnauthorized,
      fetchImpl: fetchMock,
    });

    await expect(client.get('/ventas')).rejects.toMatchObject({
      status: 401,
      requestId: 'rid-401',
    });
    expect(onUnauthorized).toHaveBeenCalledTimes(1);

    try {
      await client.get('/reportes/ventas');
      throw new Error('Debió fallar 403');
    } catch (error) {
      expect(error).toBeInstanceOf(ApiError);
      expect((error as ApiError).isForbidden()).toBe(true);
    }

    try {
      await client.post('/ventas', {});
      throw new Error('Debió fallar 409');
    } catch (error) {
      expect((error as ApiError).isConflict()).toBe(true);
    }

    try {
      await client.post('/productos', {});
      throw new Error('Debió fallar 422');
    } catch (error) {
      const apiErr = error as ApiError;
      expect(apiErr.isValidationError()).toBe(true);
      expect(apiErr.errors).toEqual({ sku: ['Duplicado'] });
    }
  });

  it('convierte fallos de red en ApiError con status 0 e isNetworkError true', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockRejectedValue(new TypeError('Failed to fetch'));
    const client = createHttpClient({ baseUrl: '/api/v1', fetchImpl: fetchMock });

    await expect(client.get('/health/live')).rejects.toMatchObject({
      name: 'ApiError',
      status: 0,
      isNetworkError: true,
      message: 'Failed to fetch',
    });
  });
});
