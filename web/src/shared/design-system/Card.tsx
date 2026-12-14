import type { ReactNode } from 'react';

export interface CardProps {
  title?: string;
  subtitle?: string;
  actions?: ReactNode;
  children: ReactNode;
  className?: string;
}

/**
 * Contenedor de superficie con borde de 1px y sombra sutil (sin tarjetas anidadas).
 */
export function Card({ title, subtitle, actions, children, className = '' }: CardProps) {
  return (
    <section
      className={['rounded-md border border-border-subtle bg-surface p-5 shadow-card', className]
        .filter(Boolean)
        .join(' ')}
    >
      {(title || subtitle || actions) && (
        <header className="mb-4 flex flex-wrap items-start justify-between gap-3">
          <div>
            {title && <h2 className="text-base font-bold text-ink-primary">{title}</h2>}
            {subtitle && <p className="mt-0.5 text-xs text-ink-muted">{subtitle}</p>}
          </div>
          {actions && <div className="flex items-center gap-2">{actions}</div>}
        </header>
      )}
      {children}
    </section>
  );
}
