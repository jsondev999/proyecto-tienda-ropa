/**
 * Formatea un monto monetario en soles peruanos con alineación fija a 2 decimales.
 */
export function formatPEN(amount: number): string {
  const safeAmount = Number.isFinite(amount) ? amount : 0;
  return `S/ ${safeAmount.toFixed(2)}`;
}

/**
 * Construye un código SKU normalizado `[CAT]-[MOD]-[COL]-[TAL]` según STD-ARQ §6.3.
 */
export function formatSku(categoria: string, modelo: string, color: string, talla: string): string {
  return [categoria, modelo, color, talla]
    .map((segment) =>
      segment
        .trim()
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, ''),
    )
    .join('-');
}
