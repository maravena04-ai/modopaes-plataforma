-- ModoPAESMate · Plataforma · Esquema de la base de datos (MySQL 5.7+ / MariaDB 10.3+)
-- Importar primero este archivo, después 02_semilla.sql y por último banco_datos.sql.gz (exportado desde el repositorio guias).
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------------------------------------------
-- Seguridad: roles, usuarios, módulos y permisos CRUD por rol
-- ---------------------------------------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug         VARCHAR(40)  NOT NULL,
  nombre       VARCHAR(80)  NOT NULL,
  descripcion  VARCHAR(255) NULL,
  es_sistema   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = no se puede borrar',
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre             VARCHAR(120) NOT NULL,
  email              VARCHAR(190) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  rol_id             INT UNSIGNED NOT NULL,
  activo             TINYINT(1)   NOT NULL DEFAULT 1,
  debe_cambiar_clave TINYINT(1)   NOT NULL DEFAULT 0,
  intentos_fallidos  INT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta    DATETIME     NULL,
  ultimo_acceso      DATETIME     NULL,
  creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en     DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email),
  KEY ix_usuarios_rol (rol_id),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modulos (
  id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug    VARCHAR(40)  NOT NULL COMMENT 'debe existir en app/Config/modulos.php',
  nombre  VARCHAR(80)  NOT NULL,
  grupo   VARCHAR(40)  NOT NULL DEFAULT 'General',
  icono   VARCHAR(40)  NULL,
  orden   INT          NOT NULL DEFAULT 0,
  activo  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_modulos_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permisos (
  rol_id     INT UNSIGNED NOT NULL,
  modulo_id  INT UNSIGNED NOT NULL,
  ver        TINYINT(1)   NOT NULL DEFAULT 0,
  crear      TINYINT(1)   NOT NULL DEFAULT 0,
  editar     TINYINT(1)   NOT NULL DEFAULT 0,
  eliminar   TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (rol_id, modulo_id),
  CONSTRAINT fk_permisos_rol    FOREIGN KEY (rol_id)    REFERENCES roles (id)   ON DELETE CASCADE,
  CONSTRAINT fk_permisos_modulo FOREIGN KEY (modulo_id) REFERENCES modulos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_intentos (
  id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip     VARCHAR(45)  NOT NULL,
  email  VARCHAR(190) NULL,
  exito  TINYINT(1)   NOT NULL DEFAULT 0,
  fecha  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_login_ip_fecha (ip, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id  INT UNSIGNED NULL,
  accion      VARCHAR(30)  NOT NULL,
  modulo      VARCHAR(40)  NULL,
  registro_id VARCHAR(60)  NULL,
  detalle     VARCHAR(255) NULL,
  ip          VARCHAR(45)  NULL,
  fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_auditoria_fecha (fecha),
  KEY ix_auditoria_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------------------------------------------
-- Banco de contenidos (se llena con banco_datos.sql.gz del repositorio guias)
-- ---------------------------------------------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS niveles (
  codigo  VARCHAR(4)  NOT NULL,
  nombre  VARCHAR(40) NOT NULL,
  orden   INT         NOT NULL DEFAULT 0,
  PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ejes (
  codigo  VARCHAR(4)  NOT NULL,
  nombre  VARCHAR(60) NOT NULL,
  PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contenidos (
  id          VARCHAR(20)  NOT NULL COMMENT 'ej. 7B-NUM-ENT',
  nivel       VARCHAR(4)   NOT NULL,
  eje         VARCHAR(4)   NOT NULL,
  titulo      VARCHAR(200) NOT NULL,
  oa_numero   VARCHAR(40)  NULL,
  oa_oficial  TEXT         NULL,
  orden       INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_contenidos_nivel_eje (nivel, eje),
  CONSTRAINT fk_contenidos_nivel FOREIGN KEY (nivel) REFERENCES niveles (codigo) ON UPDATE CASCADE,
  CONSTRAINT fk_contenidos_eje   FOREIGN KEY (eje)   REFERENCES ejes (codigo)    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subtemas (
  id            VARCHAR(24)  NOT NULL COMMENT 'ej. 7B-NUM-ENT-01',
  contenido_id  VARCHAR(20)  NOT NULL,
  nombre        VARCHAR(200) NOT NULL,
  orden         INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_subtemas_contenido (contenido_id),
  CONSTRAINT fk_subtemas_contenido FOREIGN KEY (contenido_id) REFERENCES contenidos (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teoria (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  subtema_id  VARCHAR(24)  NOT NULL,
  tipo        VARCHAR(10)  NOT NULL DEFAULT 'basica' COMMENT 'basica | ampliada',
  titulo      VARCHAR(200) NULL,
  datos       LONGTEXT     NULL COMMENT 'bloque completo en JSON',
  PRIMARY KEY (id),
  KEY ix_teoria_subtema (subtema_id),
  CONSTRAINT fk_teoria_subtema FOREIGN KEY (subtema_id) REFERENCES subtemas (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ejercicios (
  id               VARCHAR(30)  NOT NULL COMMENT 'ej. 7B-NUM-ENT-E001',
  subtema_id       VARCHAR(24)  NOT NULL,
  dificultad       CHAR(1)      NULL COMMENT 'B, M o A',
  actividad        VARCHAR(40)  NULL,
  habilidad        VARCHAR(40)  NULL,
  instruccion      TEXT         NULL,
  enunciado        TEXT         NOT NULL,
  solucion         TEXT         NULL,
  verificado       TINYINT(1)   NOT NULL DEFAULT 0,
  estado_revision  VARCHAR(20)  NOT NULL DEFAULT 'pendiente',
  origen           VARCHAR(60)  NULL,
  datos            LONGTEXT     NULL COMMENT 'registro completo en JSON',
  PRIMARY KEY (id),
  KEY ix_ejercicios_subtema (subtema_id),
  KEY ix_ejercicios_estado (estado_revision),
  CONSTRAINT fk_ejercicios_subtema FOREIGN KEY (subtema_id) REFERENCES subtemas (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS items (
  id               VARCHAR(30)  NOT NULL,
  subtema_id       VARCHAR(24)  NOT NULL,
  tipo             VARCHAR(30)  NULL COMMENT 'seleccion_multiple, verdadero_falso…',
  dificultad       CHAR(1)      NULL,
  habilidad        VARCHAR(40)  NULL,
  enunciado        TEXT         NOT NULL,
  alternativas     LONGTEXT     NULL COMMENT 'JSON',
  clave            VARCHAR(10)  NULL,
  justificacion    TEXT         NULL,
  verificado       TINYINT(1)   NOT NULL DEFAULT 0,
  estado_revision  VARCHAR(20)  NOT NULL DEFAULT 'pendiente',
  datos            LONGTEXT     NULL COMMENT 'registro completo en JSON',
  PRIMARY KEY (id),
  KEY ix_items_subtema (subtema_id),
  CONSTRAINT fk_items_subtema FOREIGN KEY (subtema_id) REFERENCES subtemas (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS figuras (
  id            VARCHAR(40)  NOT NULL COMMENT 'ej. 1M-GEO-HOM-F004',
  contenido_id  VARCHAR(20)  NOT NULL,
  ruta          VARCHAR(120) NOT NULL COMMENT 'relativa a public/figuras/',
  PRIMARY KEY (id),
  KEY ix_figuras_contenido (contenido_id),
  CONSTRAINT fk_figuras_contenido FOREIGN KEY (contenido_id) REFERENCES contenidos (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
