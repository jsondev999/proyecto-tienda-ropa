<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Auth\LoginCommand;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommand;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Domain\Auth\CredencialesInvalidasException;
use Sysell\Domain\Auth\CuentaBloqueadaException;
use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Persistence\MigrationRunner;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;

final class AuthFlowPdoIntegrationTest extends TestCase
{
    private PDO $pdo;
    private PdoUsuarioRepository $usuarios;
    private PdoAuditoriaRepository $auditoria;
    private BcryptPasswordHasher $hasher;
    private SanctumStyleTokenIssuer $tokens;
    private LoginCommandHandler $loginHandler;
    private LogoutCommandHandler $logoutHandler;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $migrationsDir = dirname(__DIR__, 2) . '/database/migrations';
        (new MigrationRunner($this->pdo, $migrationsDir))->migrate();

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS auditoria (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                usuario_id INTEGER NOT NULL,
                accion TEXT NOT NULL,
                entidad TEXT NOT NULL,
                entidad_id INTEGER,
                detalle_json TEXT,
                ip_origen TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $this->pdo->exec(
            "INSERT INTO locales (id, nombre, direccion, telefono, activo)
             VALUES (1, 'Local Principal - Av. San Martín', 'Av. San Martín N° 450, Tacna', '052-412345', 1)"
        );

        $this->usuarios = new PdoUsuarioRepository($this->pdo);
        $this->auditoria = new PdoAuditoriaRepository($this->pdo);
        $this->hasher = new BcryptPasswordHasher();
        $this->tokens = new SanctumStyleTokenIssuer('pdo_auth_integration_secret_32_chars');
        $this->loginHandler = new LoginCommandHandler($this->usuarios, $this->hasher, $this->tokens, $this->auditoria);
        $this->logoutHandler = new LogoutCommandHandler($this->tokens, $this->auditoria);

        $this->usuarios->crear(new Usuario(
            0,
            1,
            'Vendedor Prueba PDO',
            '71223344',
            'vpdo',
            $this->hasher->hash('ClaveValida123!'),
            Usuario::ROL_VENDEDOR,
            0,
            false,
            true
        ));
    }

    public function testPersisteReinicioDeIntentosTrasLoginExitosoYAuditaLogout(): void
    {
        // Arrange: 2 intentos fallidos
        for ($i = 0; $i < 2; $i++) {
            try {
                $this->loginHandler->handle(new LoginCommand('vpdo', 'Incorrecta', 'pos_token', '192.168.1.50'));
            } catch (CredencialesInvalidasException) {
            }
        }
        $trasDosFallos = $this->usuarios->buscarPorUsername('vpdo');
        $this->assertNotNull($trasDosFallos);
        $this->assertSame(2, $trasDosFallos->intentosFallidos());
        $this->assertFalse($trasDosFallos->estaBloqueado());

        // Act: login exitoso y luego logout
        $login = $this->loginHandler->handle(new LoginCommand('vpdo', 'ClaveValida123!', 'pos_token', '192.168.1.50'));
        $token = (string) $login['token'];
        $this->logoutHandler->handle(new LogoutCommand($token, (int) $login['usuario']['id'], '192.168.1.50'));

        $trasExito = $this->usuarios->buscarPorUsername('vpdo');
        $acciones = $this->pdo->query('SELECT accion FROM auditoria ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);

        // Assert
        $this->assertNotNull($trasExito);
        $this->assertSame(0, $trasExito->intentosFallidos());
        $this->assertFalse($trasExito->estaBloqueado());
        $this->assertNull($this->tokens->verificar($token));
        $this->assertSame(['LOGIN_FALLIDO', 'LOGIN_FALLIDO', 'LOGIN_EXITOSO', 'LOGOUT'], $acciones);
    }

    public function testPersisteBloqueoExactoAlTercerIntentoFallidoEnBaseDeDatos(): void
    {
        // Arrange & Act: 3 intentos fallidos consecutivos
        for ($i = 1; $i <= 2; $i++) {
            try {
                $this->loginHandler->handle(new LoginCommand('vpdo', 'MalaClave', 'spa_cookie', '192.168.1.60'));
                $this->fail('Se esperaba CredencialesInvalidasException');
            } catch (CredencialesInvalidasException $e) {
                $this->assertSame(401, $e->getCode());
            }
        }

        try {
            $this->loginHandler->handle(new LoginCommand('vpdo', 'MalaClave', 'spa_cookie', '192.168.1.60'));
            $this->fail('Se esperaba CuentaBloqueadaException en el 3er intento');
        } catch (CuentaBloqueadaException $e) {
            $this->assertSame(403, $e->getCode());
        }

        $bloqueado = $this->usuarios->buscarPorUsername('vpdo');
        $ultimaAccion = $this->pdo->query('SELECT accion FROM auditoria ORDER BY id DESC LIMIT 1')->fetchColumn();

        // Assert
        $this->assertNotNull($bloqueado);
        $this->assertSame(3, $bloqueado->intentosFallidos());
        $this->assertTrue($bloqueado->estaBloqueado());
        $this->assertSame('BLOQUEO_TERCER_FALLO', $ultimaAccion);

        // 4to intento incluso con contraseña correcta sigue bloqueado
        $this->expectException(CuentaBloqueadaException::class);
        $this->loginHandler->handle(new LoginCommand('vpdo', 'ClaveValida123!', 'spa_cookie', '192.168.1.60'));
    }
}
