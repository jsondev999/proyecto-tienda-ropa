<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryLocalRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryUsuarioRepository;
use Sysell\Infrastructure\Persistence\MigrationRunner;
use Sysell\Infrastructure\Persistence\PdoLocalRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;

final class UsuarioLocalMigrationIntegrationTest extends TestCase
{
    private PDO $pdo;
    private string $migrationsDir;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->migrationsDir = dirname(__DIR__, 2) . '/database/migrations';
    }

    public function testMigracionesLocalesYUsuariosSonIdempotentesYAlineadasASchemaSql(): void
    {
        // Arrange
        $runner = new MigrationRunner($this->pdo, $this->migrationsDir);

        // Act
        $firstRun = $runner->migrate();
        $secondRun = $runner->migrate();

        $localesCols = array_column(
            $this->pdo->query('PRAGMA table_info(locales)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );
        $usuariosCols = array_column(
            $this->pdo->query('PRAGMA table_info(usuarios)')->fetchAll(PDO::FETCH_ASSOC),
            'name'
        );

        // Assert
        $this->assertContains('0001_create_locales_table.sql', $firstRun);
        $this->assertContains('0002_create_usuarios_table.sql', $firstRun);
        $this->assertSame([], $secondRun);
        $this->assertSame(
            ['id', 'nombre', 'direccion', 'telefono', 'latitud', 'longitud', 'activo', 'created_at', 'updated_at'],
            $localesCols
        );
        $this->assertSame(
            [
                'id',
                'local_id',
                'nombre_completo',
                'documento_identidad',
                'username',
                'password_hash',
                'rol',
                'intentos_fallidos',
                'bloqueado',
                'activo',
                'ultimo_acceso',
                'created_at',
                'updated_at',
            ],
            $usuariosCols
        );
    }

    public function testRepositoriosUsuarioYLocalSoportanCrudFiltrosYRestriccionUnique(): void
    {
        // Arrange
        (new MigrationRunner($this->pdo, $this->migrationsDir))->migrate();
        $this->pdo->exec(
            "INSERT INTO locales (id, nombre, direccion, telefono, latitud, longitud, activo) VALUES
            (1, 'Local Principal - Av. San Martín', 'Av. San Martín N° 450, Tacna', '052-412345', -18.0146, -70.2536, 1),
            (2, 'Sucursal Mall - Av. Bolognesi', 'Av. Bolognesi N° 820, Tacna', '052-429876', -18.0091, -70.2489, 1);"
        );

        $localRepo = new PdoLocalRepository($this->pdo);
        $usuarioRepo = new PdoUsuarioRepository($this->pdo);

        // Act: locales
        $activos = $localRepo->listarActivos();
        $local1 = $localRepo->buscarPorId(1);
        $localInexistente = $localRepo->buscarPorId(99);

        // Act: crear, buscar, listar y actualizar usuario
        $creado = $usuarioRepo->crear(new Usuario(
            0,
            1,
            'Luis Quispe',
            '70112233',
            'lquispe',
            '$2y$12$hash_inicial_test',
            Usuario::ROL_VENDEDOR,
            0,
            false,
            true
        ));
        $porId = $usuarioRepo->buscarPorId($creado->id());
        $porDoc = $usuarioRepo->buscarPorDocumento('70112233');
        $listaVendedoresL1 = $usuarioRepo->listar(Usuario::ROL_VENDEDOR, true, 1);

        $creado->registrarFalloAutenticacion();
        $creado->registrarFalloAutenticacion();
        $creado->registrarFalloAutenticacion();
        $creado->desbloquear();
        $creado->actualizarPerfil('Luis Quispe Mod', 2, Usuario::ROL_ADMINISTRADOR);
        $creado->actualizarPasswordHash('$2y$12$hash_actualizado');
        $creado->desactivar();
        $usuarioRepo->actualizar($creado);

        $recargado = $usuarioRepo->buscarPorId($creado->id());

        // Assert
        $this->assertCount(2, $activos);
        $this->assertNotNull($local1);
        $this->assertNull($localInexistente);
        $this->assertGreaterThan(0, $creado->id());
        $this->assertNotNull($porId);
        $this->assertNotNull($porDoc);
        $this->assertCount(1, $listaVendedoresL1);
        $this->assertNotNull($recargado);
        $this->assertSame('Luis Quispe Mod', $recargado->nombreCompleto());
        $this->assertSame(2, $recargado->localId());
        $this->assertSame('ADMINISTRADOR', $recargado->rol());
        $this->assertFalse($recargado->estaActivo());
        $this->assertFalse($recargado->estaBloqueado());

        // Assert InMemory repos parity
        $memLocal = new InMemoryLocalRepository();
        $memUser = new InMemoryUsuarioRepository();
        $this->assertCount(2, $memLocal->listarActivos());
        $this->assertNotNull($memLocal->buscarPorId(1));
        $this->assertNotNull($memUser->buscarPorId(1));
        $this->assertNotNull($memUser->buscarPorDocumento('40112233'));
        $this->assertNotEmpty($memUser->listar(Usuario::ROL_VENDEDOR, true, 1));
        $memUser->crear($creado);
        $memUser->actualizar($creado);

        // Assert UNIQUE constraint on username
        $this->expectException(PDOException::class);
        $usuarioRepo->crear(new Usuario(
            0,
            1,
            'Duplicado',
            '79998888',
            'lquispe',
            '$2y$12$otro_hash',
            Usuario::ROL_VENDEDOR,
            0,
            false,
            true
        ));
    }
}
