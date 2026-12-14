/**
 * Design tokens oficiales de SYSELL Web v2.0 (Machi's),
 * alineados con `maquetacion/styles.css` y contraste WCAG 2.1 AA.
 */
export const DESIGN_TOKENS = {
  colors: {
    canvas: '#F7F6F2',
    surface: '#FFFFFF',
    muted: '#EFECE5',
    borderSubtle: '#E4E2DC',
    borderStrong: '#CBC8BF',
    inkPrimary: '#111827',
    inkSecondary: '#4B5563',
    inkMuted: '#6B7280',
    brandPrimary: '#0F3D5E',
    brandPrimaryHover: '#0A2B43',
    brandSoft: '#EBF3F9',
    brandBronze: '#9A6B2F',
    brandBronzeSoft: '#F7F1E7',
    tailorNavy: '#102437',
    status: {
      ok: { fg: '#166534', bg: '#DCFCE7', bd: '#BBF7D0' },
      warn: { fg: '#92400E', bg: '#FEF3C7', bd: '#FDE68A' },
      danger: { fg: '#991B1B', bg: '#FEE2E2', bd: '#FECACA' },
    },
  },
  radii: {
    sm: '8px',
    md: '12px',
    lg: '14px',
  },
  typography: {
    display: "'Plus Jakarta Sans', system-ui, -apple-system, sans-serif",
    sans: "'Inter', system-ui, -apple-system, sans-serif",
    mono: "'JetBrains Mono', ui-monospace, SFMono-Regular, monospace",
  },
} as const;

export type DesignTokens = typeof DESIGN_TOKENS;
