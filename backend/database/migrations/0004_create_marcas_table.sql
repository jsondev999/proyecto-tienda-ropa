-- =============================================================================
-- Migración 0004: Tabla `marcas` (Catálogo Maestro Cerrado - RF-33, RF-34, RF-74)
-- Alineada 100% a `database/schema.sql` (MySQL 8.0 InnoDB, utf8mb4_unicode_ci)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `marcas` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(80) NOT NULL UNIQUE,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_marcas_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
