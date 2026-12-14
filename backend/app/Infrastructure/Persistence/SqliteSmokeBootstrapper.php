<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;

/**
 * Inicializador SQLite determinístico para pruebas de integración y smoke test HTTP local.
 */
final class SqliteSmokeBootstrapper
{
    public static function boot(PDO $pdo): void
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');

        $ddl = [
            'CREATE TABLE IF NOT EXISTS locales (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, direccion TEXT NOT NULL, telefono TEXT, latitud REAL, longitud REAL, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT, local_id INTEGER NULL, nombre_completo TEXT NOT NULL, documento_identidad TEXT NOT NULL UNIQUE, username TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, rol TEXT NOT NULL, intentos_fallidos INTEGER NOT NULL DEFAULT 0, bloqueado INTEGER NOT NULL DEFAULT 0, activo INTEGER NOT NULL DEFAULT 1, ultimo_acceso TEXT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS categorias (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, descripcion TEXT, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS marcas (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS tallas (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS colores (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, codigo_hex TEXT, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS metodos_pago (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS productos (id INTEGER PRIMARY KEY AUTOINCREMENT, categoria_id INTEGER NOT NULL, marca_id INTEGER NOT NULL, codigo_modelo TEXT NOT NULL UNIQUE, nombre TEXT NOT NULL, descripcion TEXT, precio_compra REAL NOT NULL, precio_venta REAL NOT NULL, activo INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
            'CREATE TABLE IF NOT EXISTS imagenes_producto (id INTEGER PRIMARY KEY AUTOINCREMENT, producto_id INTEGER NOT NULL, url TEXT NOT NULL, orden INTEGER NOT NULL DEFAULT 0, activo INTEGER NOT NULL DEFAULT 1)',
            'CREATE TABLE IF NOT EXISTS variantes_producto (id INTEGER PRIMARY KEY AUTOINCREMENT, producto_id INTEGER NOT NULL, talla_id INTEGER NOT NULL, color_id INTEGER NOT NULL, sku TEXT NOT NULL UNIQUE, codigo_barras TEXT UNIQUE, activo INTEGER NOT NULL DEFAULT 1, UNIQUE(producto_id, talla_id, color_id))',
            'CREATE TABLE IF NOT EXISTS inventario (id INTEGER PRIMARY KEY AUTOINCREMENT, local_id INTEGER NOT NULL, variante_id INTEGER NOT NULL, stock_actual INTEGER NOT NULL DEFAULT 0, stock_minimo INTEGER NOT NULL DEFAULT 5, UNIQUE(local_id, variante_id))',
            'CREATE TABLE IF NOT EXISTS ventas (id INTEGER PRIMARY KEY AUTOINCREMENT, numero_ticket TEXT NOT NULL UNIQUE, client_uuid TEXT UNIQUE, local_id INTEGER NOT NULL, usuario_id INTEGER NOT NULL, subtotal REAL NOT NULL, descuento REAL NOT NULL DEFAULT 0, total REAL NOT NULL, estado TEXT NOT NULL DEFAULT "COMPLETADA", motivo_anulacion TEXT, anulado_por INTEGER, anulado_en TEXT, fecha_venta TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, sincronizado_nube INTEGER NOT NULL DEFAULT 1)',
            'CREATE TABLE IF NOT EXISTS detalle_ventas (id INTEGER PRIMARY KEY AUTOINCREMENT, venta_id INTEGER NOT NULL, variante_id INTEGER NOT NULL, cantidad INTEGER NOT NULL, precio_unitario REAL NOT NULL, costo_unitario REAL NOT NULL, subtotal REAL NOT NULL)',
            'CREATE TABLE IF NOT EXISTS pagos_venta (id INTEGER PRIMARY KEY AUTOINCREMENT, venta_id INTEGER NOT NULL, metodo_pago_id INTEGER NOT NULL, monto REAL NOT NULL, monto_recibido REAL, vuelto REAL NOT NULL DEFAULT 0, referencia TEXT)',
            'CREATE TABLE IF NOT EXISTS auditoria (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER NOT NULL, accion TEXT NOT NULL, entidad TEXT NOT NULL, entidad_id INTEGER, detalle_json TEXT, ip_origen TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
        ];
        foreach ($ddl as $sql) {
            $pdo->exec($sql);
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $pdo->exec("INSERT INTO locales (id, nombre, direccion, telefono, activo) VALUES
            (1, 'Local Principal - Av. San Martín', 'Av. San Martín N° 450, Tacna, Perú', '052-412345', 1),
            (2, 'Sucursal Mall - Av. Bolognesi', 'Av. Bolognesi N° 820, Tacna, Perú', '052-429876', 1);");

        $pdo->exec("INSERT INTO usuarios (id, local_id, nombre_completo, documento_identidad, username, password_hash, rol, intentos_fallidos, bloqueado, activo) VALUES
            (1, 1, 'Administrador General', '40112233', 'admin', '\$2y\$12\$G7vIRuMcWCTg9YTF89eFReUFqCRdjIPrIHZh3D0p0ZANn8fXy5yny', 'ADMINISTRADOR', 0, 0, 1),
            (2, 1, 'Vendedor Tienda Principal', '41223344', 'vendedor1', '\$2y\$12\$59NkaP1UTbchiH0EtuL.5OEekZR5KvjJJE65lJVKplZHPqBu06tN2', 'VENDEDOR', 0, 0, 1),
            (3, 2, 'Vendedor Sucursal Mall', '42334455', 'vendedor2', '\$2y\$12\$yUg7yTbMh08FHGlxMbDnFO.Af.g5WLV1g.L78RfhDE2Vq02xPhpRC', 'VENDEDOR', 0, 0, 1);");

        $pdo->exec("INSERT INTO categorias (id, nombre) VALUES (1, 'Camisas'), (2, 'Pantalones');");
        $pdo->exec("INSERT INTO marcas (id, nombre) VALUES (1, 'Machi''s Collection'), (2, 'Dockers');");
        $pdo->exec("INSERT INTO tallas (id, nombre) VALUES (1, 'M'), (2, 'L'), (3, '32');");
        $pdo->exec("INSERT INTO colores (id, nombre, codigo_hex) VALUES (1, 'Azul Marino', '#000080'), (2, 'Blanco', '#FFFFFF'), (3, 'Beige', '#F5F5DC');");
        $pdo->exec("INSERT INTO metodos_pago (id, nombre) VALUES (1, 'Efectivo'), (2, 'Yape'), (3, 'Plin');");

        $pdo->exec("INSERT INTO productos (id, categoria_id, marca_id, codigo_modelo, nombre, descripcion, precio_compra, precio_venta, activo) VALUES
            (1, 1, 1, 'CAM-OXF-01', 'Camisa Oxford Slim Fit', 'Camisa formal de algodón peinado manga larga', 68.00, 129.90, 1),
            (2, 2, 2, 'PAN-CHI-02', 'Pantalón Chino Gabardina', 'Pantalón casual corte recto para oficina y mostrador', 85.00, 159.00, 1);");

        $pdo->exec("INSERT INTO imagenes_producto (producto_id, url, orden, activo) VALUES
            (1, 'https://cdn.machis.pe/camisa-oxford-azul.jpg', 0, 1),
            (2, 'https://cdn.machis.pe/pantalon-chino-beige.jpg', 0, 1);");

        $pdo->exec("INSERT INTO variantes_producto (id, producto_id, talla_id, color_id, sku, activo) VALUES
            (1, 1, 1, 1, 'CAM-OXF-AZM-M', 1),
            (2, 1, 2, 2, 'CAM-OXF-BLA-L', 1),
            (3, 2, 3, 3, 'PAN-CHI-BEI-32', 1);");

        $pdo->exec("INSERT INTO inventario (local_id, variante_id, stock_actual, stock_minimo) VALUES
            (1, 1, 12, 3),
            (2, 1, 8, 3),
            (1, 2, 4, 2),
            (2, 2, 3, 2),
            (1, 3, 6, 2),
            (2, 3, 5, 2);");
    }
}
