-- =====================================================================
--  Kuvendi i Lezhës — struktura e databazës (MySQL 5.7+ / MariaDB 10.3+)
--
--  E rindërtuar nga kodi i aplikacionit (klasat në classes/).
--  Importojeni në një databazë BOSH (phpMyAdmin -> Import).
--  Nuk përmban CREATE DATABASE / USE, sepse në hosting databaza krijohet nga paneli.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notat;
DROP TABLE IF EXISTS aplikimet;
DROP TABLE IF EXISTS publikimet;
DROP TABLE IF EXISTS biografite;
DROP TABLE IF EXISTS nxenesit;
DROP TABLE IF EXISTS lendet;
DROP TABLE IF EXISTS drejtimet;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- Përdoruesit: admin, prof (mësues/kujdestar), prind, publisher, member
CREATE TABLE users (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri             VARCHAR(100) NOT NULL,
    mbiemri          VARCHAR(100) NOT NULL,
    telefoni         VARCHAR(30)  NULL,
    email            VARCHAR(190) NOT NULL,
    password         VARCHAR(255) NOT NULL,
    roli             ENUM('admin','prof','prind','publisher','member') NOT NULL DEFAULT 'member',
    foto             VARCHAR(255) NULL,
    kujdestar_klasa  VARCHAR(20)  NULL COMMENT 'Klasa ku profesori është kujdestar, p.sh. 12/3',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_roli (roli),
    KEY idx_users_kujdestar (kujdestar_klasa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Drejtimet. Kodi pret: id 1 = Natyror, id 2 = Shoqëror (prof/aplikimet_*.php)
CREATE TABLE drejtimet (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    drejtimi  VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lendet (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    lenda  VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE nxenesit (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri        VARCHAR(100) NOT NULL,
    mbiemri     VARCHAR(100) NOT NULL,
    klasa       VARCHAR(20)  NOT NULL COMMENT 'p.sh. 12/3',
    drejtim_id  INT UNSIGNED NULL,
    prind_id    INT UNSIGNED NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_nxenesit_klasa (klasa),
    KEY idx_nxenesit_prind (prind_id),
    KEY idx_nxenesit_drejtim (drejtim_id),
    CONSTRAINT fk_nxenesit_prind   FOREIGN KEY (prind_id)   REFERENCES users (id)     ON DELETE SET NULL,
    CONSTRAINT fk_nxenesit_drejtim FOREIGN KEY (drejtim_id) REFERENCES drejtimet (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notat 1–5 për dy gjysmëvjetorë × dy periudha
CREATE TABLE notat (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nxenesi_id  INT UNSIGNED NOT NULL,
    lenda_id    INT UNSIGNED NOT NULL,
    gj1_p1      TINYINT UNSIGNED NULL,
    gj1_p2      TINYINT UNSIGNED NULL,
    gj2_p1      TINYINT UNSIGNED NULL,
    gj2_p2      TINYINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_notat_nxenesi_lenda (nxenesi_id, lenda_id),
    CONSTRAINT fk_notat_nxenesi FOREIGN KEY (nxenesi_id) REFERENCES nxenesit (id) ON DELETE CASCADE,
    CONSTRAINT fk_notat_lenda   FOREIGN KEY (lenda_id)   REFERENCES lendet (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aplikimet për regjistrim (forma publike / prindi)
CREATE TABLE aplikimet (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri                 VARCHAR(100) NOT NULL,
    mbiemri              VARCHAR(100) NOT NULL,
    email                VARCHAR(190) NOT NULL,
    drejtim_id           INT UNSIGNED NOT NULL,
    qertifikata_lindjes  VARCHAR(255) NOT NULL,
    deftesa              VARCHAR(255) NOT NULL,
    status               ENUM('ne pritje','aprovuar','refuzuar') NOT NULL DEFAULT 'ne pritje',
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_aplikimet_drejtim_status (drejtim_id, status),
    CONSTRAINT fk_aplikimet_drejtim FOREIGN KEY (drejtim_id) REFERENCES drejtimet (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lajmet / publikimet (deri në 4 foto)
CREATE TABLE publikimet (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    titulli     VARCHAR(255) NOT NULL,
    njohuri     TEXT         NOT NULL,
    foto_1      VARCHAR(255) NULL,
    foto_2      VARCHAR(255) NULL,
    foto_3      VARCHAR(255) NULL,
    foto_4      VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_publikimet_created (created_at),
    CONSTRAINT fk_publikimet_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Biografitë e stafit
CREATE TABLE biografite (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    emri        VARCHAR(100) NOT NULL,
    mbiemri     VARCHAR(100) NOT NULL,
    statusi     VARCHAR(100) NULL COMMENT 'Profesor / Drejtor / etj',
    njohuri     TEXT         NOT NULL,
    foto        VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
