-- ============================================================================
-- BASE DE DATOS CORREGIDA - AULA ESTRUCTURAS (FACULTAD DE INGENIERÍA CIVIL)
-- Compatible con MySQL 8 (Docker local) y MariaDB / phpMyAdmin (InfinityFree)
-- Alineada 100% con repositories/*.php, services/*.php y api/*.php
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. Tabla de usuarios (roles exactos exigidos por auth_guard.php y auth_service.php)
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    identificador_acceso VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('primer_ingreso', 'semestres_superiores', 'profesor') NOT NULL DEFAULT 'primer_ingreso',
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_identificador (identificador_acceso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Designación administrativa única (id_designacion = 1 identifica al Profesor Administrador)
CREATE TABLE IF NOT EXISTS designacion_administrativa (
    id_designacion TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    id_profesor INT UNSIGNED NOT NULL,
    fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_designacion_profesor
        FOREIGN KEY (id_profesor) REFERENCES usuarios(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Materiales académicos (pendiente / publicado, control de concurrencia y clave idempotente)
CREATE TABLE IF NOT EXISTS materiales (
    id_material INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_autor INT UNSIGNED NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT NOT NULL,
    tema_libre VARCHAR(150) NOT NULL,
    tipo_aportante ENUM('estudiante', 'profesor') NOT NULL,
    estado ENUM('pendiente', 'publicado') NOT NULL DEFAULT 'pendiente',
    version INT UNSIGNED NOT NULL DEFAULT 1,
    clave_operacion VARCHAR(128) NOT NULL,
    fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_publicacion DATETIME NULL DEFAULT NULL,
    UNIQUE KEY uq_material_autor_clave (id_autor, clave_operacion),
    KEY idx_materiales_estado_fecha (estado, fecha_publicacion, fecha_envio),
    KEY idx_materiales_autor (id_autor),
    CONSTRAINT fk_material_autor
        FOREIGN KEY (id_autor) REFERENCES usuarios(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Recursos PDF privados asociados 1 a 1 con cada material
CREATE TABLE IF NOT EXISTS recursos (
    id_recurso INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_material INT UNSIGNED NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    clave_privada VARCHAR(255) NOT NULL,
    tipo_mime VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
    tamano_bytes INT UNSIGNED NOT NULL,
    huella_sha256 CHAR(64) NOT NULL,
    fecha_subida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_recurso_material (id_material),
    UNIQUE KEY uq_recurso_clave (clave_privada),
    CONSTRAINT fk_recurso_material
        FOREIGN KEY (id_material) REFERENCES materiales(id_material)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Historial de validaciones emitidas por el profesor administrador
CREATE TABLE IF NOT EXISTS validaciones (
    id_validacion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_material INT UNSIGNED NOT NULL,
    id_profesor INT UNSIGNED NOT NULL,
    fecha_validacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_validaciones_material (id_material),
    CONSTRAINT fk_validacion_material
        FOREIGN KEY (id_material) REFERENCES materiales(id_material)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_validacion_profesor
        FOREIGN KEY (id_profesor) REFERENCES usuarios(id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NOTA PARA CREAR EL PRIMER PROFESOR ADMINISTRADOR Y COLABORADORES:
-- 1) Registra las cuentas desde registro.php o inserta con password_hash() de PHP.
-- 2) Promueve al profesor y asígnalo como administrador único (id_designacion = 1):
--    UPDATE usuarios SET rol = 'profesor' WHERE identificador_acceso = 'TU_ID_DOCENTE';
--    INSERT INTO designacion_administrativa (id_designacion, id_profesor)
--    SELECT 1, id_usuario FROM usuarios WHERE identificador_acceso = 'TU_ID_DOCENTE'
--    ON DUPLICATE KEY UPDATE id_profesor = VALUES(id_profesor);
-- 3) Para promover a un estudiante de semestres superiores:
--    UPDATE usuarios SET rol = 'semestres_superiores' WHERE identificador_acceso = 'TU_ID_ESTUDIANTE';
-- ============================================================================
