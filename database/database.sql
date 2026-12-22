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
    CONSTRAINT UQ_usuarios_email UNIQUE (email),
    CONSTRAINT chk_usuario_nombre_sin_arroba
        CHECK (nombre_usuario NOT LIKE '%@%'),
    CONSTRAINT chk_email_con_arroba
        CHECK (email LIKE '%@%')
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



-- ============================================================================
-- 5. TABLA: CURSOS
-- ============================================================================
CREATE TABLE cursos (
    id_curso INT AUTO_INCREMENT,
    codigo VARCHAR(20) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    nivel VARCHAR(50) NOT NULL,
    grupo VARCHAR(10) NOT NULL,
    anio_academico VARCHAR(9) NOT NULL, -- Formato esperado: "2026-2027"
    aula VARCHAR(30) NULL DEFAULT NULL,
    turno ENUM('mañana', 'tarde', 'noche') NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE, -- Baja lógica (Req. 3.5)
    
    CONSTRAINT PK_cursos PRIMARY KEY (id_curso),
    CONSTRAINT UQ_cursos_codigo_anio UNIQUE (codigo, anio_academico), -- Unicidad combinada (Req. 3.0)
    CONSTRAINT CK_cursos_fechas CHECK (fecha_fin > fecha_inicio)      -- Regla de negocio (Req. 3.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. TABLA: ASIGNATURAS
-- ============================================================================
CREATE TABLE asignaturas (
    id_asignatura INT AUTO_INCREMENT,
    codigo VARCHAR(20) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    descripcion TEXT NULL DEFAULT NULL,
    horas_semanales TINYINT NOT NULL,
    activa BOOLEAN NOT NULL DEFAULT TRUE, -- Baja lógica (Req. 3.5)
    
    CONSTRAINT PK_asignaturas PRIMARY KEY (id_asignatura),
    CONSTRAINT UQ_asignaturas_codigo UNIQUE (codigo),
    CONSTRAINT CK_asignaturas_horas CHECK (horas_semanales > 0)          -- Regla de negocio (Req. 3.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. TABLA PUENTE: CURSO_PROFESOR (Relación de Cursos, Profesores y Asignaturas)
-- ============================================================================
CREATE TABLE curso_profesor (
    id_curso_profesor INT AUTO_INCREMENT,
    id_curso INT NOT NULL,
    id_profesor INT NOT NULL,
    id_asignatura INT NOT NULL,
    fecha_asignacion DATE NOT NULL,
    
    CONSTRAINT PK_curso_profesor PRIMARY KEY (id_curso_profesor),
    -- Evita duplicar la misma asignatura con el mismo profesor en el mismo curso (Req. 3.0)
    CONSTRAINT UQ_curso_prof_asig UNIQUE (id_curso, id_profesor, id_asignatura),
    
    CONSTRAINT FK_curso_prof_cursos FOREIGN KEY (id_curso) 
        REFERENCES cursos (id_curso) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_curso_prof_profesores FOREIGN KEY (id_profesor) 
        REFERENCES profesores (id_profesor) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_curso_prof_asignaturas FOREIGN KEY (id_asignatura) 
        REFERENCES asignaturas (id_asignatura) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. TABLA: MATRÍCULAS
-- ============================================================================
CREATE TABLE matriculas (
    id_matricula INT AUTO_INCREMENT,
    id_alumno INT NOT NULL,
    id_curso INT NOT NULL,
    fecha_matricula DATE NOT NULL,
    estado ENUM('activa', 'baja', 'finalizada') NOT NULL DEFAULT 'activa',
    observaciones TEXT NULL DEFAULT NULL,
    
    CONSTRAINT PK_matriculas PRIMARY KEY (id_matricula),
    CONSTRAINT UQ_matricula_alumno_curso UNIQUE (id_alumno, id_curso), -- No duplicar en el mismo año (Req. 2.4/3.0)
    
    CONSTRAINT FK_matriculas_alumnos FOREIGN KEY (id_alumno) 
        REFERENCES alumnos (id_alumno) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_matriculas_cursos FOREIGN KEY (id_curso) 
        REFERENCES cursos (id_curso) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. TABLA: EVALUACIONES
-- ============================================================================
CREATE TABLE evaluaciones (
    id_evaluacion INT AUTO_INCREMENT,
    nombre VARCHAR(60) NOT NULL, -- Ej: "Primera Evaluación"
    anio_academico VARCHAR(9) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    porcentaje DECIMAL(5,2) NULL DEFAULT NULL,
    
    CONSTRAINT PK_evaluaciones PRIMARY KEY (id_evaluacion),
    CONSTRAINT UQ_evaluacion_nombre_anio UNIQUE (nombre, anio_academico),
    CONSTRAINT CK_evaluaciones_porcentaje CHECK (porcentaje BETWEEN 0 AND 100) -- Regla de negocio (Req. 3.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. TABLA: CALIFICACIONES (El núcleo de las notas)
-- ============================================================================
CREATE TABLE calificaciones (
    id_calificacion INT AUTO_INCREMENT,
    id_matricula INT NOT NULL,
    id_asignatura INT NOT NULL,
    id_evaluacion INT NOT NULL,
    id_profesor INT NOT NULL,
    nota DECIMAL(4,2) NOT NULL,
    observaciones VARCHAR(500) NULL DEFAULT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT PK_calificaciones PRIMARY KEY (id_calificacion),
    -- Una única nota por matrícula, asignatura y evaluación (Req. 3.0)
    CONSTRAINT UQ_calificacion_unica UNIQUE (id_matricula, id_asignatura, id_evaluacion),
    CONSTRAINT CK_calificaciones_nota CHECK (nota BETWEEN 0.00 AND 10.00), -- Validación de nota (Req. 2.5/3.0)
    
    CONSTRAINT FK_calificaciones_matriculas FOREIGN KEY (id_matricula) 
        REFERENCES matriculas (id_matricula) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_calificaciones_asignaturas FOREIGN KEY (id_asignatura) 
        REFERENCES asignaturas (id_asignatura) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_calificaciones_evaluaciones FOREIGN KEY (id_evaluacion) 
        REFERENCES evaluaciones (id_evaluacion) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT FK_calificaciones_profesores FOREIGN KEY (id_profesor) 
        REFERENCES profesores (id_profesor) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. TABLA: AUDITORÍA DE CALIFICACIONES (Registro de cambios en notas)
-- ============================================================================

CREATE TABLE calificaciones_auditoria (
    id_auditoria INT AUTO_INCREMENT PRIMARY KEY,
    id_calificacion INT NOT NULL,
    id_usuario INT NOT NULL,

    nota_anterior DECIMAL(4,2) NOT NULL,
    nota_nueva DECIMAL(4,2) NOT NULL,

    observaciones_anteriores VARCHAR(500) NULL,
    observaciones_nuevas VARCHAR(500) NULL,

    fecha_modificacion DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT FK_auditoria_calificacion
        FOREIGN KEY (id_calificacion)
        REFERENCES calificaciones(id_calificacion)
        ON DELETE RESTRICT,

    CONSTRAINT FK_auditoria_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
        ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- 12. TABLA: INTENTOS DE LOGIN (Registro de intentos de inicio de sesión)
-- ============================================================================

CREATE TABLE intentos_login (
    ip_hash CHAR(64) NOT NULL,
    ventana INT UNSIGNED NOT NULL,
    intentos INT UNSIGNED NOT NULL DEFAULT 0,

    PRIMARY KEY (ip_hash, ventana)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

