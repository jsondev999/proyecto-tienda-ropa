-- =============================================================================
-- Migración 0001: Tabla `locales` (Tiendas Físicas Machi's — Tacna)
-- Alineada 100% a `database/schema.sql` (MySQL 8.0 InnoDB, utf8mb4_unicode_ci)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `locales` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL UNIQUE,
    `direccion` VARCHAR(255) NOT NULL,
    `telefono` VARCHAR(20) NULL,
    `latitud` DECIMAL(10, 8) NULL,
    `longitud` DECIMAL(11, 8) NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_locales_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
