import type { ReactNode } from 'react';
import { BrowserRouter } from 'react-router-dom';

export interface AppProvidersProps {
  children: ReactNode;
}

/**
 * Proveedores globales de enrutamiento para SYSELL Web v2.0.
 */
export function AppProviders({ children }: AppProvidersProps) {
  return (
    <BrowserRouter future={{ v7_startTransition: true, v7_relativeSplatPath: true }}>
      {children}
    </BrowserRouter>
  );
}
