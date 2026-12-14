import type { HttpAuthMode } from '@/shared/http';
import type { UserRole } from '@/shared/types/api';

export type UsuarioRol = UserRole;

export interface UsuarioPublico {
  id: number;
  local_id: number | null;
  nombre_completo: string;
  documento_identidad?: string;
  username: string;
  rol: UsuarioRol;
  bloqueado: boolean;
  activo: boolean;
  ultimo_acceso?: string | null;
  created_at?: string;
}

export interface LoginRequestPayload {
  username: string;
  password: string;
  client_mode: HttpAuthMode;
}

export interface LoginResponseData {
  token: string | null;
  expires_in_seconds: number;
  client_mode: HttpAuthMode;
  usuario: UsuarioPublico;
}

export interface AuthSession {
  usuario: UsuarioPublico;
  clientMode: HttpAuthMode;
  token: string | null;
  expiresInSeconds: number;
}
