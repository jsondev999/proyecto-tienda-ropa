import type { FeatureModuleDescriptor } from '@/shared/types/api';

export const AUTH_MODULE: FeatureModuleDescriptor = {
  id: 'auth',
  code: 'M1',
  name: 'Autenticación y Seguridad RBAC',
  basePath: '/login',
  sprintTarget: 'Sprint 1',
};
