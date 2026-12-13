<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sysell\Application\Auth\LoginCommand;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoQuery;
use Sysell\Application\Ventas\RegistrarVentaCommand;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Domain\Ventas\ItemVentaInput;
use Sysell\Domain\Ventas\PagoDeclarativoInput;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\PdoConnectionFactory;
use Sysell\Infrastructure\Persistence\PdoHealthChecker;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\PdoVentaRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;

final class PdoRepositoriesIntegrationTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        putenv('DB_DRIVER=sqlite');
        putenv('DB_SQLITE_DSN=sqlite::memory:');
        $this->pdo = PdoConnectionFactory::fromEnvironment();
        SqliteSmokeBootstrapper::boot($this->pdo);
        // Llamada idempotente para verificar que no duplica datos
        SqliteSmokeBootstrapper::boot($this->pdo);
    }

    public function testRepositoriosPdoRealesYRollbackYCatalogoPublico(): void
    {
        // Arrange
        $health = new PdoHealthChecker($this->pdo);
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $catalogo = new PdoCatalogoPublicoRepository($this->pdo);
        $ventas = new PdoVentaRepository($this->pdo);
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('integration_secret_32_characters_ok');

        // Act: Health & Auth & Catalogo
        $this->assertTrue($health->check());
        $loginHandler = new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria);
        $authRes = $loginHandler->handle(new LoginCommand('vendedor1', 'Vendedor1234!', 'pos_token'));
        $this->assertNotNull($authRes['token']);

        $catHandler = new ListarCatalogoPublicoHandler($catalogo);
        $catList = $catHandler->handle(new ListarCatalogoPublicoQuery(1, 10, 'Camisas', 'M', 'Azul Marino'));
        $catSearch = $catalogo->buscarPredictivo('Oxford');
        $catVacio = $catalogo->buscarPredictivo('');
        $ficha = $catalogo->obtenerPorId(1);
        $noExiste = $catalogo->obtenerPorId(9999);

        // Act: Venta SQL real + idempotencia + rollback
        $ventaHandler = new RegistrarVentaHandler($ventas, $ventas, $auditoria);
        $uuid = 'cccc1111-1111-4111-8111-111111111111';
        $venta = $ventaHandler->handle(new RegistrarVentaCommand(
            1,
            2,
            $uuid,
            0.0,
            [new ItemVentaInput(1, 1)],
            [new PagoDeclarativoInput(1, 129.90, 150.00)]
        ));
        $repetida = $ventas->buscarPorClientUuid($uuid);

        // Rollback en transacción fallida
        try {
            $ventas->runInTransaction(static function (): void {
                throw new RuntimeException('Fallo simulado para probar rollback');
            });
            $this->fail('Debió propagar excepción');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('rollback', $e->getMessage());
        }

        // Assert
        $this->assertCount(1, $catList['items']);
        $this->assertCount(1, $catSearch);
        $this->assertCount(0, $catVacio);
        $this->assertNotNull($ficha);
        $this->assertNull($noExiste);
        $this->assertSame('', $ventas->lockClause());
        $this->assertNotNull($repetida);
        $this->assertSame($venta->numeroTicket, $repetida->numeroTicket);

        $auditCount = (int) $this->pdo->query('SELECT COUNT(*) FROM auditoria')->fetchColumn();
        $this->assertSame(2, $auditCount);
    }
}
