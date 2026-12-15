
DROP DATABASE IF EXISTS Gaming_Center_2;
CREATE DATABASE Gaming_Center_2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE Gaming_Center_2;

-- =====================================================================
-- 1. USUARIOS Y ROLES
--    Los usuarios no se deshabilitan: se eliminan con DELETE.
-- =====================================================================
CREATE TABLE tbl_rol (
    ID_Rol     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre_Rol VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tbl_usuario (                      -- antes tbl_gamemaster
    ID_Usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Username   VARCHAR(71)  NOT NULL UNIQUE,    -- formato "Nombre.Apellido"
    Nombre     VARCHAR(30)  NOT NULL,
    Apellido   VARCHAR(40)  NOT NULL,
    Pass_Hash  VARCHAR(255) NOT NULL,
    ID_Rol     INT UNSIGNED NOT NULL,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (ID_Rol) REFERENCES tbl_rol (ID_Rol)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. RECURSOS: ZONAS, TIPOS, SALAS, CAPACIDADES, MÓDULOS
-- =====================================================================
CREATE TABLE tbl_zona (
    ID_Zona     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre_Zona VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tbl_tipo_sala (
    ID_Tipo_Sala INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Tipo         VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tbl_sala (
    ID_Sala      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre_Sala  VARCHAR(50)  NOT NULL UNIQUE,
    Imagen       VARCHAR(255) NULL DEFAULT NULL,   -- ruta de la imagen (el admin puede cambiarla)
    ID_Tipo_Sala INT UNSIGNED NOT NULL,
    ID_Zona      INT UNSIGNED NOT NULL,
    CONSTRAINT fk_sala_tipo FOREIGN KEY (ID_Tipo_Sala) REFERENCES tbl_tipo_sala (ID_Tipo_Sala),
    CONSTRAINT fk_sala_zona FOREIGN KEY (ID_Zona)      REFERENCES tbl_zona (ID_Zona)
) ENGINE=InnoDB;

CREATE TABLE tbl_modulo_capacitat (
    ID_Capacitat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Capacitat    TINYINT UNSIGNED NOT NULL UNIQUE
) ENGINE=InnoDB;

-- El estado Libre/Ocupado ya no se guarda: se calcula (ver 03_consultas.sql)
-- a partir de la ocupación abierta o de una reserva en curso.
CREATE TABLE tbl_modulo (
    ID_Modulo     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre_Modulo VARCHAR(50)  NOT NULL UNIQUE,
    ID_Sala       INT UNSIGNED NOT NULL,
    ID_Capacitat  INT UNSIGNED NOT NULL,            -- nº máximo de lugares de juego
    CONSTRAINT fk_modulo_sala FOREIGN KEY (ID_Sala)      REFERENCES tbl_sala (ID_Sala),
    CONSTRAINT fk_modulo_cap  FOREIGN KEY (ID_Capacitat) REFERENCES tbl_modulo_capacitat (ID_Capacitat)
) ENGINE=InnoDB;

-- =====================================================================
-- 3. LUGARES DE JUEGO (INVENTARIO)
--    ID_Modulo NULL  = en inventario (no está en ningún módulo)
--    Estado Averiado = retirado de producción (ID_Modulo debe ser NULL)
--    Al eliminar un módulo, PHP debe antes poner ID_Modulo = NULL a sus lugares.
-- =====================================================================
CREATE TABLE tbl_lugar_juego (
    ID_Lugar    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Codigo      VARCHAR(30)  NOT NULL UNIQUE,       -- etiqueta de inventario, ej. PC-001
    Descripcion VARCHAR(100) NULL,
    Estado      ENUM('Operativo','Averiado') NOT NULL DEFAULT 'Operativo',
    ID_Modulo   INT UNSIGNED NULL DEFAULT NULL,
    CONSTRAINT fk_lugar_modulo FOREIGN KEY (ID_Modulo) REFERENCES tbl_modulo (ID_Modulo),
    CONSTRAINT chk_lugar_averiado CHECK (Estado = 'Operativo' OR ID_Modulo IS NULL)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. RESERVAS
--    Una reserva bloquea un módulo en un día y franja horaria.
--    Al eliminar un módulo, PHP debe antes borrar sus reservas.
--    ID_Gamemaster sin FK: así se puede eliminar al usuario y la
--    reserva conserva su Username.
-- =====================================================================
CREATE TABLE tbl_reserva (
    ID_Reserva          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_Modulo           INT UNSIGNED NOT NULL,
    ID_Gamemaster       INT UNSIGNED NULL,
    Username_Gamemaster VARCHAR(71)  NOT NULL,
    Nombre_Cliente      VARCHAR(50)  NOT NULL,
    Cantidad_Personas   TINYINT UNSIGNED NOT NULL,
    Fecha               DATE NOT NULL,
    Hora_Ini            TIME NOT NULL,
    Hora_Fin            TIME NOT NULL,
    Estado              ENUM('Activa','Cancelada') NOT NULL DEFAULT 'Activa',
    Fecha_Creacion      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_reserva_franja CHECK (Hora_Ini < Hora_Fin),
    CONSTRAINT fk_reserva_modulo FOREIGN KEY (ID_Modulo) REFERENCES tbl_modulo (ID_Modulo),
    INDEX idx_reserva_busqueda (ID_Modulo, Fecha, Estado)
) ENGINE=InnoDB;

-- =====================================================================
-- 5. HISTORIALES
--    Tablas históricas SIN FK: guardan el ID y una "foto" del nombre,
--    así se pueden eliminar usuarios, módulos y lugares sin perder historial
--    ni necesitar ON DELETE.
-- =====================================================================

-- Ocupaciones (Fecha_Fin NULL = módulo ocupado ahora)
CREATE TABLE tbl_ocupacion (
    ID_Ocupacion        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_Modulo           INT UNSIGNED NOT NULL,
    Nombre_Modulo       VARCHAR(50)  NOT NULL,
    ID_Gamemaster       INT UNSIGNED NOT NULL,
    Username_Gamemaster VARCHAR(71)  NOT NULL,
    ID_Reserva          INT UNSIGNED NULL,           -- si proviene de una reserva
    Nombre_Cliente      VARCHAR(50)  NOT NULL,
    Cantidad_Personas   TINYINT UNSIGNED NOT NULL,
    Fecha_Ini           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Fecha_Fin           DATETIME NULL DEFAULT NULL,
    INDEX idx_ocup_abierta (ID_Modulo, Fecha_Fin)
) ENGINE=InnoDB;

-- Login / logout
CREATE TABLE tbl_log (
    ID_Log     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_Usuario INT UNSIGNED NOT NULL,
    Username   VARCHAR(71)  NOT NULL,
    Accion     ENUM('LOGIN','LOGOUT') NOT NULL,
    Duracion   INT NOT NULL,
    Fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Movimientos de lugares de juego (los inserta PHP en cada cambio)
CREATE TABLE tbl_historial_lugar (
    ID_Historial       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ID_Lugar           INT UNSIGNED NOT NULL,
    Codigo_Lugar       VARCHAR(30)  NOT NULL,
    Evento             ENUM('ALTA','ASIGNADO','MOVIDO','RETIRADO','AVERIADO','REPARADO') NOT NULL,
    ID_Modulo_Origen   INT UNSIGNED NULL,
    Modulo_Origen      VARCHAR(50)  NULL,
    ID_Modulo_Destino  INT UNSIGNED NULL,
    Modulo_Destino     VARCHAR(50)  NULL,
    ID_Usuario         INT UNSIGNED NOT NULL,
    Username_Usuario   VARCHAR(71)  NOT NULL,
    Fecha              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;