<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaHandler;
use Sysell\Application\Catalogos\GestionCatalogosMaestrosHandler;
use Sysell\Application\Productos\ActualizarProductoHandler;
use Sysell\Application\Productos\EliminarProductoProtegidoHandler;
use Sysell\Application\Productos\RegistrarProductoConVariantesHandler;
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Infrastructure\Observability\SignalHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\PdoCategoriaRepository;
use Sysell\Infrastructure\Persistence\PdoColorRepository;
use Sysell\Infrastructure\Persistence\PdoConnectionFactory;
use Sysell\Infrastructure\Persistence\PdoHealthChecker;
use Sysell\Infrastructure\Persistence\PdoLocalRepository;
use Sysell\Infrastructure\Persistence\PdoMarcaRepository;
use Sysell\Infrastructure\Persistence\PdoMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\PdoProductoAdminRepository;
use Sysell\Infrastructure\Persistence\PdoTallaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\PdoVentaRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

$logger = new StructuredJsonLogger();
SignalHandler::register($logger);

$driver = getenv('DB_DRIVER') ?: 'mysql';
if ($driver === 'memory' || $driver === 'sqlite') {
    $sqliteFile = getenv('DB_SQLITE_FILE') ?: (sys_get_temp_dir() . '/sysell-runtime.sqlite');
    $pdo = new PDO('sqlite:' . $sqliteFile);
    SqliteSmokeBootstrapper::boot($pdo);
} else {
    $pdo = PdoConnectionFactory::fromEnvironment();
}

$usuarios = new PdoUsuarioRepository($pdo);
$locales = new PdoLocalRepository($pdo);
$categorias = new PdoCategoriaRepository($pdo);
$marcas = new PdoMarcaRepository($pdo);
$tallas = new PdoTallaRepository($pdo);
$colores = new PdoColorRepository($pdo);
$metodosPago = new PdoMetodoPagoRepository($pdo);
$productosAdmin = new PdoProductoAdminRepository($pdo);
$catalogo = new PdoCatalogoPublicoRepository($pdo);
$ventas = new PdoVentaRepository($pdo);
$auditoria = new PdoAuditoriaRepository($pdo);
$healthChecker = new PdoHealthChecker($pdo);

$secret = getenv('APP_TOKEN_SECRET') ?: 'sysell_dev_local_secret_min_32_characters';
$tokens = new SanctumStyleTokenIssuer($secret);
$hasher = new BcryptPasswordHasher();

$router = new Router(
    new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria),
    new LogoutCommandHandler($tokens, $auditoria),
    new ListarCatalogoPublicoHandler($catalogo),
    new BuscarCatalogoPredictivoHandler($catalogo),
    new ObtenerFichaPrendaPublicaHandler($catalogo),
    new RegistrarVentaHandler($ventas, $ventas, $auditoria),
    $tokens,
    static fn (): bool => $healthChecker->check(),
    $logger,
    new GestionCatalogosMaestrosHandler(
        $categorias,
        $marcas,
        $tallas,
        $colores,
        $metodosPago,
        $locales,
        $auditoria
    ),
    new GestionUsuariosHandler($usuarios, $hasher, $tokens, $auditoria),
    new RegistrarProductoConVariantesHandler($productosAdmin, $categorias, $marcas, $tallas, $colores, $auditoria),
    new EliminarProductoProtegidoHandler($productosAdmin, $auditoria),
    $productosAdmin,
    new ActualizarProductoHandler($productosAdmin, $auditoria)
);

$response = $router->dispatch(RequestContext::fromGlobals());
$response->send();
