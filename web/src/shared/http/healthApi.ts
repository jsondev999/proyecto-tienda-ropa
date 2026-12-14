import type { HealthLiveResponse, HealthReadyResponse } from '@/shared/types/api';
import { httpClient, type HttpClient } from './httpClient';

/**
 * Consulta el liveness probe de la API (`GET /api/v1/health/live`).
 */
export function checkHealthLive(client: HttpClient = httpClient): Promise<HealthLiveResponse> {
  return client.get<HealthLiveResponse>('/health/live');
}

/**
 * Consulta el readiness probe de la API y base de datos (`GET /api/v1/health/ready`).
 */
export function checkHealthReady(client: HttpClient = httpClient): Promise<HealthReadyResponse> {
  return client.get<HealthReadyResponse>('/health/ready');
}
