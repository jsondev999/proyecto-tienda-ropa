import type { FeatureModuleDescriptor } from '@/shared/types/api';

export const AUTH_MODULE: FeatureModuleDescriptor = {
  id: 'auth',
  code: 'M1',
  name: 'Autenticación y Seguridad RBAC',
  basePath: '/login',
  sprintTarget: 'Sprint 1',
};

export { LoginView, type LoginViewProps } from './LoginView';
export { loginUsuario, logoutUsuario, mapAuthErrorMessage } from './authApi';
export {
  clearAuthSession,
  createAuthHttpClient,
  getStoredAccessToken,
  loadAuthSession,
  saveAuthSession,
  type AuthHttpClientOptions,
} from './authSession';
export type {
  AuthSession,
  LoginRequestPayload,
  LoginResponseData,
  UsuarioPublico,
  UsuarioRol,
} from './types';
