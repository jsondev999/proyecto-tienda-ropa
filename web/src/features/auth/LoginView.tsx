import { useId, useState, type FormEvent } from 'react';
import { Button } from '@/shared/design-system';
import type { HttpAuthMode, HttpClient } from '@/shared/http';
import { loginUsuario, mapAuthErrorMessage } from './authApi';
import { saveAuthSession } from './authSession';
import type { AuthSession } from './types';

export interface LoginViewProps {
  defaultClientMode?: HttpAuthMode;
  client?: HttpClient;
  onLoginSuccess?: (session: AuthSession) => void;
  onBackToPublicCatalog?: () => void;
}

/**
 * Vista de acceso de personal fiel al Design System Machi's (`maquetacion/`)
 * con soporte dual Sanctum (`spa_cookie` / `pos_token`), enmascaramiento y mensajes seguros (RNF-07).
 */
export function LoginView({
  defaultClientMode = 'spa_cookie',
  client,
  onLoginSuccess,
  onBackToPublicCatalog,
}: LoginViewProps) {
  const titleId = useId();
  const usernameId = useId();
  const passwordId = useId();
  const errorId = useId();

  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [clientMode, setClientMode] = useState<HttpAuthMode>(defaultClientMode);
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<{ username?: string; password?: string }>({});

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();

    const trimmedUser = username.trim();
    const nextFieldErrors: { username?: string; password?: string } = {};

    if (!trimmedUser) {
      nextFieldErrors.username = 'El usuario es obligatorio.';
    }
    if (!password) {
      nextFieldErrors.password = 'La contraseña es obligatoria.';
    }

    if (nextFieldErrors.username || nextFieldErrors.password) {
      setFieldErrors(nextFieldErrors);
      setErrorMessage('Completa los campos obligatorios antes de continuar.');
      return;
    }

    setFieldErrors({});
    setErrorMessage(null);
    setSubmitting(true);

    try {
      const data = await loginUsuario(
        {
          username: trimmedUser,
          password,
          client_mode: clientMode,
        },
        client,
      );

      const session: AuthSession = {
        usuario: data.usuario,
        clientMode: data.client_mode,
        token: data.token,
        expiresInSeconds: data.expires_in_seconds,
      };
      saveAuthSession(session);
      setPassword('');
      onLoginSuccess?.(session);
    } catch (error) {
      setErrorMessage(mapAuthErrorMessage(error));
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <main
      id="main-content"
      className="grid min-h-dvh grid-cols-1 bg-canvas text-ink-primary lg:grid-cols-[1.05fr_1fr]"
    >
      <section
        aria-label="Identidad del sistema"
        className="flex flex-col justify-between gap-8 border-b border-[#1E3A54] bg-brand-navy px-6 py-7 text-canvas lg:border-b-0 lg:border-r lg:p-10"
      >
        <div>
          <span className="inline-flex items-center gap-2.5 font-display text-lg font-bold tracking-tight text-white">
            <span
              aria-hidden="true"
              className="inline-flex h-8 w-8 items-center justify-center rounded-sm bg-brand-primary font-display text-sm font-bold text-white ring-1 ring-white/20"
            >
              M
            </span>
            Machi&apos;s
          </span>

          <h2 className="mt-6 font-display text-2xl font-bold leading-tight text-white lg:text-3xl">
            SYSELL Web v2.0 — Control Integral de Tiendas
          </h2>
          <p className="mt-3 max-w-[46ch] text-sm leading-relaxed text-[#D5E1EB]">
            Plataforma interna de gestión para indumentaria masculina en Tacna, sincronizando
            existencias y operaciones en dos sucursales.
          </p>

          <div className="mt-7 grid max-w-[440px] gap-3">
            <div className="rounded-sm border border-white/15 bg-white/5 px-3.5 py-3 text-sm text-[#E5EDF4]">
              <strong className="font-semibold text-white">Inventario Multilocal &amp; Kardex:</strong>{' '}
              Trazabilidad auditada de ingresos, mermas y traslados entre San Martín y Bolognesi.
            </div>
            <div className="rounded-sm border border-white/15 bg-white/5 px-3.5 py-3 text-sm text-[#E5EDF4]">
              <strong className="font-semibold text-white">Mostrador POS Ágil:</strong> Registro de
              salidas en menos de 1 minuto con medios de pago declarativos y ticket interno RF-76.
            </div>
            <div className="rounded-sm border border-white/15 bg-white/5 px-3.5 py-3 text-sm text-[#E5EDF4]">
              <strong className="font-semibold text-white">Seguridad RBAC (RF-06):</strong>{' '}
              Protección activa de sesión y bloqueo automático al tercer intento fallido
              consecutivo.
            </div>
          </div>
        </div>

        <p className="text-xs text-[#C2D2E0]">Machi&apos;s Indumentaria Masculina · Tacna, Perú</p>
      </section>

      <section className="grid place-items-center bg-canvas p-6 sm:p-8">
        <div
          aria-labelledby={titleId}
          className="flex w-full max-w-[430px] flex-col gap-5 rounded-md border border-border-subtle bg-surface p-7 shadow-card"
        >
          <div>
            <h1 id={titleId} className="font-display text-2xl font-bold text-ink-primary">
              Acceso al Sistema
            </h1>
            <p className="mt-1 text-sm text-ink-secondary">
              Ingresa tus credenciales asignadas por administración.
            </p>
          </div>

          <form onSubmit={handleSubmit} noValidate className="flex flex-col gap-4">
            <div className="flex flex-col gap-1.5">
              <label htmlFor={usernameId} className="text-sm font-medium text-ink-primary">
                Usuario
              </label>
              <input
                id={usernameId}
                name="username"
                type="text"
                required
                maxLength={50}
                autoComplete="username"
                placeholder="Ingresa tu usuario"
                value={username}
                onChange={(event) => {
                  setUsername(event.target.value);
                  if (fieldErrors.username) {
                    setFieldErrors((prev) => ({ ...prev, username: undefined }));
                  }
                }}
                aria-invalid={Boolean(fieldErrors.username)}
                aria-describedby={fieldErrors.username ? `${usernameId}-err` : undefined}
                className="min-h-[42px] w-full rounded-sm border border-border-strong bg-surface px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted focus:border-brand-primary"
              />
              {fieldErrors.username ? (
                <p id={`${usernameId}-err`} className="text-xs font-medium text-status-danger-fg">
                  {fieldErrors.username}
                </p>
              ) : null}
            </div>

            <div className="flex flex-col gap-1.5">
              <label htmlFor={passwordId} className="text-sm font-medium text-ink-primary">
                Contraseña
              </label>
              <div className="flex items-stretch gap-2">
                <input
                  id={passwordId}
                  name="password"
                  type={showPassword ? 'text' : 'password'}
                  required
                  autoComplete="current-password"
                  placeholder="Ingresa tu contraseña"
                  value={password}
                  onChange={(event) => {
                    setPassword(event.target.value);
                    if (fieldErrors.password) {
                      setFieldErrors((prev) => ({ ...prev, password: undefined }));
                    }
                  }}
                  aria-invalid={Boolean(fieldErrors.password)}
                  aria-describedby={fieldErrors.password ? `${passwordId}-err` : undefined}
                  className="min-h-[42px] min-w-0 flex-1 rounded-sm border border-border-strong bg-surface px-3 py-2 text-sm text-ink-primary placeholder:text-ink-muted focus:border-brand-primary"
                />
                <Button
                  type="button"
                  variant="secondary"
                  size="sm"
                  aria-pressed={showPassword}
                  aria-label="Mostrar u ocultar contraseña"
                  onClick={() => setShowPassword((prev) => !prev)}
                  className="shrink-0"
                >
                  {showPassword ? 'Ocultar' : 'Mostrar'}
                </Button>
              </div>
              {fieldErrors.password ? (
                <p id={`${passwordId}-err`} className="text-xs font-medium text-status-danger-fg">
                  {fieldErrors.password}
                </p>
              ) : null}
            </div>

            <fieldset className="rounded-sm border border-border-subtle bg-canvas p-3">
              <legend className="px-1 text-xs font-semibold uppercase tracking-wide text-ink-secondary">
                Modo de sesión Sanctum
              </legend>
              <div className="mt-1 grid grid-cols-1 gap-2 sm:grid-cols-2">
                <label className="flex cursor-pointer items-center gap-2 rounded-sm border border-border-subtle bg-surface px-2.5 py-2 text-xs font-medium text-ink-primary has-[:checked]:border-brand-primary has-[:checked]:bg-brand-soft">
                  <input
                    type="radio"
                    name="client_mode"
                    value="spa_cookie"
                    checked={clientMode === 'spa_cookie'}
                    onChange={() => setClientMode('spa_cookie')}
                    className="accent-brand-primary"
                  />
                  <span>Web SPA (Cookie)</span>
                </label>
                <label className="flex cursor-pointer items-center gap-2 rounded-sm border border-border-subtle bg-surface px-2.5 py-2 text-xs font-medium text-ink-primary has-[:checked]:border-brand-primary has-[:checked]:bg-brand-soft">
                  <input
                    type="radio"
                    name="client_mode"
                    value="pos_token"
                    checked={clientMode === 'pos_token'}
                    onChange={() => setClientMode('pos_token')}
                    className="accent-brand-primary"
                  />
                  <span>Terminal POS (Bearer)</span>
                </label>
              </div>
            </fieldset>

            {errorMessage ? (
              <p
                id={errorId}
                role="alert"
                className="rounded-sm border border-status-danger-bd bg-status-danger-bg px-3 py-2 text-sm font-medium text-status-danger-fg"
              >
                {errorMessage}
              </p>
            ) : null}

            <Button type="submit" disabled={submitting} className="min-h-[44px] w-full text-base">
              {submitting ? 'Verificando…' : 'Iniciar Sesión'}
            </Button>
          </form>

          {onBackToPublicCatalog ? (
            <Button
              type="button"
              variant="subtle"
              size="sm"
              onClick={onBackToPublicCatalog}
              className="w-full"
            >
              ← Volver al Catálogo Digital Público
            </Button>
          ) : null}
        </div>
      </section>
    </main>
  );
}
