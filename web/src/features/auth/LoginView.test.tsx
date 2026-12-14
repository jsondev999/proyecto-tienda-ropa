import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ApiError, type HttpClient } from '@/shared/http';
import { LoginView } from './LoginView';
import { clearAuthSession, loadAuthSession } from './authSession';

function createMockHttpClient(postImpl: HttpClient['post']): HttpClient {
  return {
    request: vi.fn(),
    get: vi.fn(),
    post: postImpl,
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
  };
}

describe('LoginView', () => {
  beforeEach(() => {
    clearAuthSession();
  });

  it('renderiza identidad Machi\'s, campos accesibles y cero botones de simulación', () => {
    const client = createMockHttpClient(vi.fn());
    const { container } = render(<LoginView client={client} />);

    expect(screen.getByRole('heading', { name: /Acceso al Sistema/i })).toBeInTheDocument();
    expect(screen.getByLabelText(/^Usuario$/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/^Contraseña$/i)).toHaveAttribute('type', 'password');
    expect(screen.getByText(/Seguridad RBAC \(RF-06\)/i)).toBeInTheDocument();
    expect(container.textContent?.toLowerCase()).not.toContain('simular');
    expect(container.textContent?.toLowerCase()).not.toContain('precio_compra');
  });

  it('exige campos obligatorios sin llamar al servidor cuando están vacíos', async () => {
    const postSpy = vi.fn();
    const client = createMockHttpClient(postSpy);
    render(<LoginView client={client} />);

    fireEvent.click(screen.getByRole('button', { name: /Iniciar Sesión/i }));

    expect(await screen.findByRole('alert')).toHaveTextContent(/Completa los campos obligatorios/i);
    expect(screen.getByText(/El usuario es obligatorio/i)).toBeInTheDocument();
    expect(screen.getByText(/La contraseña es obligatoria/i)).toBeInTheDocument();
    expect(postSpy).not.toHaveBeenCalled();
  });

  it('alterna visibilidad de contraseña con botón accesible', () => {
    const client = createMockHttpClient(vi.fn());
    render(<LoginView client={client} />);

    const passwordInput = screen.getByLabelText(/^Contraseña$/i);
    const toggleBtn = screen.getByRole('button', { name: /Mostrar u ocultar contraseña/i });

    expect(passwordInput).toHaveAttribute('type', 'password');
    expect(toggleBtn).toHaveAttribute('aria-pressed', 'false');

    fireEvent.click(toggleBtn);
    expect(passwordInput).toHaveAttribute('type', 'text');
    expect(toggleBtn).toHaveAttribute('aria-pressed', 'true');
  });

  it('inicia sesión en modo pos_token, persiste sesión y notifica onLoginSuccess', async () => {
    const postSpy = vi.fn().mockResolvedValue({
      request_id: 'req-pos-1',
      data: {
        token: 'pat_pos_secret_123',
        expires_in_seconds: 28800,
        client_mode: 'pos_token',
        usuario: {
          id: 2,
          local_id: 1,
          nombre_completo: 'Vendedor Tienda Principal',
          username: 'vendedor1',
          rol: 'VENDEDOR',
          bloqueado: false,
          activo: true,
        },
      },
      message: 'Acceso concedido.',
      errors: null,
    });
    const onLoginSuccess = vi.fn();
    const client = createMockHttpClient(postSpy);

    render(<LoginView client={client} onLoginSuccess={onLoginSuccess} />);

    fireEvent.change(screen.getByLabelText(/^Usuario$/i), { target: { value: 'vendedor1' } });
    fireEvent.change(screen.getByLabelText(/^Contraseña$/i), { target: { value: 'ClavePrueba123!' } });
    fireEvent.click(screen.getByLabelText(/Terminal POS \(Bearer\)/i));
    fireEvent.click(screen.getByRole('button', { name: /Iniciar Sesión/i }));

    await waitFor(() => expect(onLoginSuccess).toHaveBeenCalledTimes(1));
    expect(postSpy).toHaveBeenCalledWith(
      '/auth/login',
      { username: 'vendedor1', password: 'ClavePrueba123!', client_mode: 'pos_token' },
      { authMode: 'pos_token' },
    );
    expect(loadAuthSession()?.token).toBe('pat_pos_secret_123');
    expect(screen.getByLabelText(/^Contraseña$/i)).toHaveValue('');
  });

  it('muestra mensajes genéricos ante 401 y bloqueo al 3er fallo ante 403', async () => {
    const postSpy = vi
      .fn()
      .mockRejectedValueOnce(new ApiError({ message: 'detalle interno', status: 401 }))
      .mockRejectedValueOnce(new ApiError({ message: 'bloqueado', status: 403 }));
    const client = createMockHttpClient(postSpy);

    render(<LoginView client={client} />);

    fireEvent.change(screen.getByLabelText(/^Usuario$/i), { target: { value: 'vendedor1' } });
    fireEvent.change(screen.getByLabelText(/^Contraseña$/i), { target: { value: 'erronea' } });

    fireEvent.click(screen.getByRole('button', { name: /Iniciar Sesión/i }));
    expect(await screen.findByRole('alert')).toHaveTextContent(/Credenciales inválidas/i);

    fireEvent.click(screen.getByRole('button', { name: /Iniciar Sesión/i }));
    expect(await screen.findByRole('alert')).toHaveTextContent(/Cuenta bloqueada o inactiva/i);
  });
});
