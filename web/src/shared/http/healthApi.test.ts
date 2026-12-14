import { describe, expect, it, vi } from 'vitest';
import { ApiError } from './ApiError';
import { checkHealthLive, checkHealthReady } from './healthApi';
import { createHttpClient } from './httpClient';

describe('healthApi', () => {
  it('consulta /health/live y retorna estado ok', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(
      new Response(
        JSON.stringify({
          request_id: 'rid-live',
          status: 'ok',
          service: 'sysell-api',
          checks: { runtime: 'ok', database: 'skipped' },
          timestamp: '2026-12-14T04:00:00Z',
        }),
        { status: 200, headers: { 'Content-Type': 'application/json' } },
      ),
    );
    const client = createHttpClient({ baseUrl: '/api/v1', fetchImpl: fetchMock });

    const res = await checkHealthLive(client);

    expect(res.status).toBe('ok');
    expect(res.service).toBe('sysell-api');
    expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/health/live');
  });

  it('consulta /health/ready en 200 ok y propaga ApiError 503 si está degraded', async () => {
    const fetchMock = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(
        new Response(
          JSON.stringify({
            request_id: 'rid-ready-ok',
            status: 'ok',
            service: 'sysell-api',
            checks: { runtime: 'ok', database: 'ok' },
            timestamp: '2026-12-14T04:00:01Z',
          }),
          { status: 200, headers: { 'Content-Type': 'application/json' } },
        ),
      )
      .mockResolvedValueOnce(
        new Response(
          JSON.stringify({
            request_id: 'rid-ready-down',
            status: 'degraded',
            service: 'sysell-api',
            checks: { runtime: 'shutting_down', database: 'skipped' },
            timestamp: '2026-12-14T04:00:02Z',
          }),
          { status: 503, headers: { 'Content-Type': 'application/json' } },
        ),
      );
    const client = createHttpClient({ baseUrl: '/api/v1', fetchImpl: fetchMock });

    const ok = await checkHealthReady(client);
    expect(ok.status).toBe('ok');
    expect(ok.checks.database).toBe('ok');

    try {
      await checkHealthReady(client);
      throw new Error('Debió lanzar 503');
    } catch (error) {
      expect(error).toBeInstanceOf(ApiError);
      expect((error as ApiError).status).toBe(503);
      expect((error as ApiError).requestId).toBe('rid-ready-down');
    }
  });
});
