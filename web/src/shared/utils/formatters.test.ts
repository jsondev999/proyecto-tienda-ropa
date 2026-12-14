import { describe, expect, it } from 'vitest';
import { formatPEN, formatSku } from './formatters';

describe('formatters', () => {
  it('formatea montos en soles peruanos con 2 decimales fijos', () => {
    expect(formatPEN(0)).toBe('S/ 0.00');
    expect(formatPEN(129.9)).toBe('S/ 129.90');
    expect(formatPEN(250)).toBe('S/ 250.00');
  });

  it('normaliza segmentos SKU al estándar [CAT]-[MOD]-[COL]-[TAL]', () => {
    expect(formatSku('cam', ' oxf-01 ', 'azm', 'm')).toBe('CAM-OXF01-AZM-M');
    expect(formatSku('pan', 'chi', 'neg', '32')).toBe('PAN-CHI-NEG-32');
  });
});
