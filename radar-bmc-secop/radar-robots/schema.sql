-- ============================================================
--  Radar BMC/SECOP · Esquema de base de datos (MariaDB 11.x)
--  Ejecutar UNA vez en la base creada desde Plesk (Databases).
-- ============================================================
SET NAMES utf8mb4;

-- Procesos detectados (BMC o SECOP)
CREATE TABLE IF NOT EXISTS procesos (
  id                BIGINT AUTO_INCREMENT PRIMARY KEY,
  fuente            VARCHAR(10)  NOT NULL,              -- 'SECOP' | 'BMC'
  hash_dedupe       CHAR(64)     NOT NULL,              -- huella para no duplicar
  id_externo        VARCHAR(120) NULL,                  -- id del proceso en la fuente
  entidad           VARCHAR(400) NULL,
  departamento      VARCHAR(120) NULL,
  ciudad            VARCHAR(160) NULL,
  objeto            TEXT         NULL,
  categoria         VARCHAR(300) NULL,                  -- categoría/clasificación de la fuente
  unspsc            VARCHAR(40)  NULL,
  modalidad         VARCHAR(200) NULL,
  valor             DECIMAL(18,2) NULL,
  fecha_publicacion DATE         NULL,
  fecha_cierre      DATE         NULL,                  -- rueda / recepción de ofertas
  url               VARCHAR(600) NULL,
  de_interes        TINYINT(1)   NOT NULL DEFAULT 0,    -- coincide con categorías marcadas
  estado_seguimiento VARCHAR(40) NOT NULL DEFAULT 'Nuevo', -- CRM: Nuevo/Contactado/...
  raw_json          LONGTEXT     NULL,                  -- registro original de la fuente
  first_seen_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_checked_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_hash (hash_dedupe),
  KEY idx_fuente (fuente),
  KEY idx_cierre (fecha_cierre),
  KEY idx_interes (de_interes),
  KEY idx_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorías de interés de la firma (editable por el equipo)
CREATE TABLE IF NOT EXISTS categorias_interes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  termino    VARCHAR(300) NOT NULL,     -- palabra o frase a buscar en objeto/categoría
  activo     TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_termino (termino)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bitácora de cada corrida del robot (para saber si está vivo)
CREATE TABLE IF NOT EXISTS robot_log (
  id            BIGINT AUTO_INCREMENT PRIMARY KEY,
  fuente        VARCHAR(10)  NOT NULL,
  inicio_at     DATETIME     NOT NULL,
  fin_at        DATETIME     NULL,
  http_status   INT          NULL,
  revisados     INT          NOT NULL DEFAULT 0,
  nuevos        INT          NOT NULL DEFAULT 0,
  actualizados  INT          NOT NULL DEFAULT 0,
  de_interes    INT          NOT NULL DEFAULT 0,
  error         TEXT         NULL,
  KEY idx_inicio (inicio_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Semilla mínima de categorías (ajusta a tu firma; borra las que no apliquen)
INSERT IGNORE INTO categorias_interes (termino) VALUES
  ('cafe'), ('arroz'), ('carne'), ('pollo'), ('leche'),
  ('alimento'), ('aseo'), ('papel'), ('dotacion'), ('calzado'),
  ('combustible'), ('diesel'), ('fruta'), ('panela'), ('azucar'),
  ('leguminosa'), ('grano'), ('vestuario'), ('mobiliario');
