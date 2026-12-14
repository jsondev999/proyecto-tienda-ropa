import type { ReactNode } from 'react';
import { StatusDot, type StatusTone } from './StatusDot';

export type BadgeVariant = 'ok' | 'warn' | 'danger' | 'neutral';

export interface BadgeProps {
  variant?: BadgeVariant;
  children: ReactNode;
  className?: string;
}

const BADGE_CLASSES: Record<BadgeVariant, string> = {
  ok: 'bg-status-ok-bg text-status-ok-fg border-status-ok-bd',
  warn: 'bg-status-warn-bg text-status-warn-fg border-status-warn-bd',
  danger: 'bg-status-danger-bg text-status-danger-fg border-status-danger-bd',
  neutral: 'bg-muted text-ink-secondary border-border-subtle',
};

const TONE_MAP: Record<BadgeVariant, StatusTone> = {
  ok: 'ok',
  warn: 'warn',
  danger: 'danger',
  neutral: 'brand',
};

/**
 * Etiqueta de estado WCAG 1.4.1 (siempre acompaña color con indicador y texto).
 */
export function Badge({ variant = 'neutral', children, className = '' }: BadgeProps) {
  return (
    <span
      className={[
        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold',
        BADGE_CLASSES[variant],
        className,
      ]
        .filter(Boolean)
        .join(' ')}
    >
      <StatusDot tone={TONE_MAP[variant]} />
      <span>{children}</span>
    </span>
  );
}
