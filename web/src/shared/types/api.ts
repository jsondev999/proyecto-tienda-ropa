/**
 * Contratos de tipos compartidos alineados 1:1 con `docs/api/openapi.yaml` (OpenAPI 3.1.0).
 */
export type UserRole = 'ADMINISTRADOR' | 'VENDEDOR';

export interface ApiEnvelope<T> {
  request_id: string;
  data: T;
  meta?: PaginationMeta;
  message: string;
  errors: Record<string, unknown> | string[] | null;
}

export interface ApiErrorEnvelope {
  request_id: string;
  data: Record<string, unknown> | null;
  message: string;
  errors: Record<string, unknown> | string[] | null;
}

export interface PaginationMeta {
  page: number;
  pageSize: number;
  total: number;
  totalPages: number;
}

export interface PaginatedData<T> {
  items: T[];
  pagination: PaginationMeta;
}

export interface HealthLiveResponse {
  request_id: string;
  status: 'ok' | 'degraded';
  service: string;
  checks: {
    runtime?: string;
    database?: string;
  };
  timestamp: string;
}

export type HealthReadyResponse = HealthLiveResponse;

export interface FeatureModuleDescriptor {
  id: 'auth' | 'usuarios' | 'inventario' | 'ventas' | 'reportes' | 'catalogo';
  code: 'M1' | 'M2' | 'M3' | 'M4' | 'M5';
  name: string;
  basePath: string;
  sprintTarget: string;
}
