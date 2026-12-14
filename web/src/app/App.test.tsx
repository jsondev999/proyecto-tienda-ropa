import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { App } from './App';
import { AppProviders } from './AppProviders';

describe('App', () => {
  it("muestra la identidad Machi's y los 5 módulos planificados sin filtrar costos internos", () => {
    const { container } = render(
      <AppProviders>
        <App />
      </AppProviders>,
    );

    expect(screen.getByText(/Machi's · Indumentaria Masculina/i)).toBeInTheDocument();
    expect(screen.getAllByText('M1').length).toBeGreaterThanOrEqual(1);
    expect(screen.getByText('M2')).toBeInTheDocument();
    expect(screen.getByText('M3')).toBeInTheDocument();
    expect(screen.getByText('M4')).toBeInTheDocument();
    expect(screen.getByText('M5')).toBeInTheDocument();
    expect(screen.getByText(/Ruta: \/catalogo/)).toBeInTheDocument();
    expect(container.textContent?.toLowerCase()).not.toContain('precio_compra');
  });
});
