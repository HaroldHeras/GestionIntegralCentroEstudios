-- ============================================================================
-- 1. CONFIGURACIÓN E INICIALIZACIÓN DE LA BASE DE DATOS
-- ============================================================================
CREATE DATABASE IF NOT EXISTS gestion_centro_estudios
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gestion_centro_estudios;

-- ============================================================================
-- 2. TABLA: USUARIOS (Gestión de credenciales y roles)
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT,
    nombre_usuario VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'profesor') NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    ultimo_acceso DATETIME NULL DEFAULT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT PK_usuarios PRIMARY KEY (id_usuario),
    CONSTRAINT UQ_usuarios_nombre UNIQUE (nombre_usuario),
    CONSTRAINT UQ_usuarios_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. TABLA: PROFESORES (Datos personales y vinculación a usuarios)
-- ============================================================================
CREATE TABLE profesores (
    id_profesor INT AUTO_INCREMENT,
    id_usuario INT NULL DEFAULT NULL, -- NULL porque no todos necesitan credenciales (Req. 3.1)
    nif VARCHAR(15) NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    apellidos VARCHAR(120) NOT NULL,
    fecha_nacimiento DATE NULL DEFAULT NULL,
    telefono VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    especialidad VARCHAR(120) NOT NULL,
    fecha_alta DATE NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE, -- Baja lógica (Req. 3.5)
    
    CONSTRAINT PK_profesores PRIMARY KEY (id_profesor),
    CONSTRAINT UQ_profesores_nif UNIQUE (nif),
    CONSTRAINT UQ_profesores_email UNIQUE (email),
    CONSTRAINT FK_profesores_usuarios FOREIGN KEY (id_usuario) 
        REFERENCES usuarios (id_usuario) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE,
    CONSTRAINT UQ_profesores_usuario UNIQUE (id_usuario) -- Máximo un usuario por profesor (Req. 3.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TABLA: ALUMNOS (Datos personales y de contacto)
-- ============================================================================
CREATE TABLE alumnos (
    id_alumno INT AUTO_INCREMENT,
    nie VARCHAR(20) NOT NULL,
    nif VARCHAR(15) NULL DEFAULT NULL, -- NULL si no se informa (Req. 3.0)
    nombre VARCHAR(80) NOT NULL,
    apellidos VARCHAR(120) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    telefono VARCHAR(20) NULL DEFAULT NULL,
    email VARCHAR(150) NULL DEFAULT NULL,
    direccion VARCHAR(255) NOT NULL,
    localidad VARCHAR(100) NOT NULL,
    codigo_postal VARCHAR(10) NOT NULL,
    nombre_tutor VARCHAR(150) NOT NULL,
    telefono_tutor VARCHAR(20) NOT NULL,
    email_tutor VARCHAR(150) NULL DEFAULT NULL,
    fecha_alta DATE NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE, -- Baja lógica (Req. 3.5)
    
    CONSTRAINT PK_alumnos PRIMARY KEY (id_alumno),
    CONSTRAINT UQ_alumnos_nie UNIQUE (nie),
    CONSTRAINT UQ_alumnos_nif UNIQUE (nif)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
