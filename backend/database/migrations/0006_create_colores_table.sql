-- =============================================================================
-- Migración 0006: Tabla `colores` (Catálogo Maestro Cerrado - RF-31, RF-32, RF-74)
-- Alineada 100% a `database/schema.sql` (MySQL 8.0 InnoDB, utf8mb4_unicode_ci)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `colores` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(50) NOT NULL UNIQUE,
    `codigo_hex` VARCHAR(7) NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_colores_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
