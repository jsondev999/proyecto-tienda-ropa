-- =============================================================================
-- Migración 0002: Tabla `usuarios` (Cuentas, Roles RBAC y Seguridad RF-06/RF-73)
-- Alineada 100% a `database/schema.sql` (MySQL 8.0 InnoDB, utf8mb4_unicode_ci)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `local_id` BIGINT UNSIGNED NULL,
    `nombre_completo` VARCHAR(150) NOT NULL,
    `documento_identidad` VARCHAR(20) NOT NULL UNIQUE,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol` ENUM('ADMINISTRADOR', 'VENDEDOR') NOT NULL,
    `intentos_fallidos` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `bloqueado` TINYINT(1) NOT NULL DEFAULT 0,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `ultimo_acceso` TIMESTAMP NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_usuarios_local` FOREIGN KEY (`local_id`)
        REFERENCES `locales` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_usuarios_username` (`username`),
    INDEX `idx_usuarios_rol` (`rol`),
    INDEX `idx_usuarios_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
