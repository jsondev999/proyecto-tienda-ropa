/**
 * Configuración de entorno del cliente web (12-Factor Factor III).
 */
export const appEnv = {
  apiBaseUrl: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  appName: "SYSELL Web v2.0 — Machi's",
} as const;
