import { useEffect, useState } from 'react';
import {
  AUTH_MODULE,
  LoginView,
  clearAuthSession,
  createAuthHttpClient,
  loadAuthSession,
  logoutUsuario,
  type AuthSession,
} from '@/features/auth';
import { CATALOGO_MODULE } from '@/features/catalogo';
import { INVENTARIO_MODULE } from '@/features/inventario';
import { REPORTES_MODULE } from '@/features/reportes';
import { USUARIOS_MODULE } from '@/features/usuarios';
import { VENTAS_MODULE } from '@/features/ventas';
import { appEnv } from '@/shared/config/env';
import { Badge, Button, Card, StatusDot } from '@/shared/design-system';
import type { FeatureModuleDescriptor } from '@/shared/types/api';

const MODULES_OVERVIEW: FeatureModuleDescriptor[] = [
  AUTH_MODULE,
  INVENTARIO_MODULE,
  VENTAS_MODULE,
  REPORTES_MODULE,
  CATALOGO_MODULE,
  USUARIOS_MODULE,
];

function isLoginHash(): boolean {
  return typeof window !== 'undefined' && window.location.hash === '#/login';
}

/**
 * Carcasa base del monorepo frontend SYSELL Web v2.0 (Machi's)
 * conectada con LoginView (TSK-01.4) y sesión dual Sanctum.
 */
export function App() {
  const [view, setView] = useState<'overview' | 'login'>(() =>
    isLoginHash() ? 'login' : 'overview',
  );
  const [session, setSession] = useState<AuthSession | null>(() => loadAuthSession());
  const [loggingOut, setLoggingOut] = useState(false);

  useEffect(() => {
    const onHashChange = () => {
      setView(isLoginHash() ? 'login' : 'overview');
    };
    window.addEventListener('hashchange', onHashChange);
    return () => window.removeEventListener('hashchange', onHashChange);
  }, []);

  function navigateTo(target: 'overview' | 'login') {
    setView(target);
    if (typeof window !== 'undefined') {
      window.location.hash = target === 'login' ? '#/login' : '';
    }
  }

  async function handleLogout() {
    if (!session) {
      return;
    }
    setLoggingOut(true);
    try {
      const client = createAuthHttpClient(session.clientMode);
      await logoutUsuario(session.clientMode, client);
    } catch {
      // Limpiamos la sesión local aun si el token ya expiró en servidor.
    } finally {
      clearAuthSession();
      setSession(null);
      setLoggingOut(false);
      navigateTo('login');
    }
  }

  if (view === 'login') {
    return (
      <LoginView
        onLoginSuccess={(nextSession) => {
          setSession(nextSession);
          navigateTo('overview');
        }}
        onBackToPublicCatalog={() => navigateTo('overview')}
      />
    );
  }

  return (
    <div className="min-h-screen bg-canvas text-ink-primary">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-3 focus:z-50 focus:rounded-sm focus:bg-brand-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"
      >
        Saltar al contenido principal
      </a>

      <header className="border-b border-border-subtle bg-surface">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-4">
          <div className="flex items-center gap-3">
            <span className="inline-flex h-9 w-9 items-center justify-center rounded-sm bg-brand-navy font-display text-sm font-bold text-white">
              M
            </span>
            <div>
              <p className="font-display text-base font-bold tracking-tight text-ink-primary">
                Machi&apos;s · Indumentaria Masculina
              </p>
              <p className="text-xs text-ink-muted">
                SYSELL Web v2.0 — Base Monorepo Frontend (Tacna · L1 &amp; L2)
              </p>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <Badge variant="ok">Sprint 1 · M1</Badge>
            <span className="rounded-sm border border-border-subtle bg-muted px-2.5 py-1 font-mono text-xs text-ink-secondary">
              API: {appEnv.apiBaseUrl}
            </span>
            {session ? (
              <>
                <Badge variant="neutral">
                  {session.usuario.username} · {session.usuario.rol}
                </Badge>
                <Button variant="secondary" size="sm" onClick={handleLogout} disabled={loggingOut}>
                  {loggingOut ? 'Cerrando…' : 'Cerrar Sesión'}
                </Button>
              </>
            ) : (
              <Button variant="primary" size="sm" onClick={() => navigateTo('login')}>
                Acceso de Personal
              </Button>
            )}
          </div>
        </div>
      </header>

      <main id="main-content" className="mx-auto max-w-6xl space-y-6 px-5 py-8">
        <Card
          title="Arquitectura Frontend Preparada"
          subtitle="Design System oficial alabastro/carbón/azul sastrería guiado por maquetacion/ y contrato OpenAPI 3.1.0."
        >
          <p className="text-sm leading-relaxed text-ink-secondary">
            Base React 18 + TypeScript estricto + Vite + Tailwind CSS lista para construir los 5
            módulos oficiales en los Sprints 1 a 4 sin acoplar dominio ni exponer información
            interna en vitrina pública.
          </p>
        </Card>

        <Card
          title="Mapa de Módulos Planificados (M1–M5)"
          subtitle="Cada módulo cuenta con espacio reservado en src/features/ para su implementación incremental."
        >
          <ul className="divide-y divide-border-subtle">
            {MODULES_OVERVIEW.map((mod) => (
              <li
                key={mod.id}
                className="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-1 last:pb-1"
              >
                <div className="flex items-center gap-3">
                  <StatusDot tone={mod.code === 'M5' ? 'ok' : 'brand'} />
                  <div>
                    <p className="text-sm font-semibold text-ink-primary">
                      <span className="mr-2 font-mono text-xs text-brand-primary">{mod.code}</span>
                      {mod.name}
                    </p>
                    <p className="font-mono text-xs text-ink-muted">Ruta: {mod.basePath}</p>
                  </div>
                </div>
                <Badge variant="neutral">{mod.sprintTarget}</Badge>
              </li>
            ))}
          </ul>
        </Card>
      </main>
    </div>
  );
}
