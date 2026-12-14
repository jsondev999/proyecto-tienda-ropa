import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { Button } from './Button';

describe('Button', () => {
  it('renderiza variantes y responde al evento click', async () => {
    const user = userEvent.setup();
    const handleClick = vi.fn();

    render(
      <Button variant="primary" onClick={handleClick}>
        Registrar venta
      </Button>,
    );

    const button = screen.getByRole('button', { name: 'Registrar venta' });
    await user.click(button);

    expect(button).toHaveClass('bg-brand-primary');
    expect(handleClick).toHaveBeenCalledTimes(1);
  });

  it('no dispara click cuando está deshabilitado', async () => {
    const user = userEvent.setup();
    const handleClick = vi.fn();

    render(
      <Button variant="secondary" disabled onClick={handleClick}>
        Sin stock
      </Button>,
    );

    const button = screen.getByRole('button', { name: 'Sin stock' });
    await user.click(button);

    expect(button).toBeDisabled();
    expect(handleClick).not.toHaveBeenCalled();
  });
});
