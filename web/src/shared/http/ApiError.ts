export interface ApiErrorParams {
  message: string;
  status: number;
  requestId?: string | null;
  errors?: Record<string, unknown> | string[] | null;
  isNetworkError?: boolean;
}

/**
 * Error HTTP estructurado alineado con `ErrorResponse` de OpenAPI 3.1.0 (`docs/api/openapi.yaml`).
 */
export class ApiError extends Error {
  readonly status: number;
  readonly requestId: string | null;
  readonly errors: Record<string, unknown> | string[] | null;
  readonly isNetworkError: boolean;

  constructor({
    message,
    status,
    requestId = null,
    errors = null,
    isNetworkError = false,
  }: ApiErrorParams) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.requestId = requestId;
    this.errors = errors;
    this.isNetworkError = isNetworkError;
  }

  isUnauthorized(): boolean {
    return this.status === 401;
  }

  isForbidden(): boolean {
    return this.status === 403;
  }

  isConflict(): boolean {
    return this.status === 409;
  }

  isValidationError(): boolean {
    return this.status === 422;
  }
}
