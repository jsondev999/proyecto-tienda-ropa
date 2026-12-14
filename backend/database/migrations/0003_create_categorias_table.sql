-- =============================================================================
-- Migración 0003: Tabla `categorias` (Catálogo Maestro Cerrado - RF-26..28, RF-74)
-- Alineada 100% a `database/schema.sql` (MySQL 8.0 InnoDB, utf8mb4_unicode_ci)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `categorias` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(80) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_categorias_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
