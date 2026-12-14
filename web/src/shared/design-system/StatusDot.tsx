export type StatusTone = 'ok' | 'warn' | 'danger' | 'brand';

export interface StatusDotProps {
  tone?: StatusTone;
  className?: string;
}

const DOT_CLASSES: Record<StatusTone, string> = {
  ok: 'bg-status-ok-fg',
  warn: 'bg-status-warn-fg',
  danger: 'bg-status-danger-fg',
  brand: 'bg-brand-primary',
};

/**
 * Indicador compacto semántico para estados de stock, conectividad y módulos.
 */
export function StatusDot({ tone = 'brand', className = '' }: StatusDotProps) {
  return (
    <span
      aria-hidden="true"
      className={['inline-block h-2 w-2 shrink-0 rounded-full', DOT_CLASSES[tone], className]
        .filter(Boolean)
        .join(' ')}
    />
  );
}
