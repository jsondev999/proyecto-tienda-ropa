import { ApiError, httpClient, type HttpAuthMode, type HttpClient } from '@/shared/http';
import type { ApiEnvelope } from '@/shared/types/api';
import type { LoginRequestPayload, LoginResponseData } from './types';

/**
 * Autentica un usuario contra `/api/v1/auth/login` en modo dual Sanctum (`spa_cookie` o `pos_token`).
 */
export async function loginUsuario(
  payload: LoginRequestPayload,
  client: HttpClient = httpClient,
): Promise<LoginResponseData> {
  const response = await client.post<ApiEnvelope<LoginResponseData>>(
    '/auth/login',
    {
      username: payload.username.trim(),
      password: payload.password,
      client_mode: payload.client_mode,
    },
    { authMode: payload.client_mode },
  );

  return response.data;
}

/**
 * Cierra la sesión activa y revoca el token o cookie Sanctum en `/api/v1/auth/logout`.
 */
export async function logoutUsuario(
  authMode: HttpAuthMode,
  client: HttpClient = httpClient,
): Promise<void> {
  await client.post<ApiEnvelope<null>>('/auth/logout', {}, { authMode });
}

/**
 * Traduce errores HTTP de autenticación a mensajes seguros sin filtrar detalles internos (RNF-07).
 */
export function mapAuthErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.isNetworkError || error.status === 0) {
      return 'No se pudo conectar con el servidor. Verifica la red e intenta nuevamente.';
    }
    if (error.status === 401) {
      return 'Credenciales inválidas. Verifica tu usuario y contraseña.';
    }
    if (error.status === 403) {
      return 'Cuenta bloqueada o inactiva tras intentos fallidos. Contacta al Administrador.';
    }
    if (error.status === 422) {
      return 'Ingresa un usuario y contraseña válidos para iniciar sesión.';
    }
    if (error.status === 429) {
      return 'Demasiados intentos recientes. Espera unos segundos antes de volver a intentar.';
    }
    return 'No se pudo iniciar sesión en este momento. Intenta nuevamente.';
  }

  return 'No se pudo iniciar sesión en este momento. Intenta nuevamente.';
}
