-- ============================================================
--  HOMEFIX - Platforma e shërbimeve shtëpiake
--  Bazë e të dhënave: homefix_db (MySQL 8 / MariaDB 10.4+)
--  Importimi:  mysql -u root -p --default-character-set=utf8mb4 < database/homefix_db.sql
--  Ose nga phpMyAdmin (Import > zgjidhni skedarin > utf8mb4).
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS homefix_db;
CREATE DATABASE homefix_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE homefix_db;

-- ------------------------------------------------------------
-- 1. TABELAT (15 tabela relacionale)
-- ------------------------------------------------------------

-- Rolet: 1 = klient, 2 = mjeshtër, 3 = administrator
CREATE TABLE Rolet (
  ID_Roli       TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  Kodi          VARCHAR(20)  NOT NULL UNIQUE,
  Emri          VARCHAR(50)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Llogaritë e të gjithë përdoruesve
CREATE TABLE Perdoruesit (
  ID_Perdoruesi  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Roli        TINYINT UNSIGNED NOT NULL,
  Emri           VARCHAR(60)  NOT NULL,
  Mbiemri        VARCHAR(60)  NOT NULL,
  Email          VARCHAR(120) NOT NULL UNIQUE,
  Telefoni       VARCHAR(25)  NULL,
  Fjalekalimi    VARCHAR(255) NOT NULL,
  Qyteti         VARCHAR(80)  NULL,
  Statusi        ENUM('aktiv','pezulluar') NOT NULL DEFAULT 'aktiv',
  Avatari        VARCHAR(255) NULL,
  UltimaHyrje    DATETIME     NULL,
  KrijuarMe      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PerditesuarMe  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_perdoruesi_roli FOREIGN KEY (ID_Roli) REFERENCES Rolet(ID_Roli)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_perdoruesi_roli (ID_Roli),
  INDEX idx_perdoruesi_qyteti (Qyteti),
  INDEX idx_perdoruesi_statusi (Statusi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kategoritë e shërbimeve (Slug përdoret në URL)
CREATE TABLE Kategorite (
  ID_Kategoria  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  Emri          VARCHAR(80)  NOT NULL UNIQUE,
  Slug          VARCHAR(80)  NOT NULL UNIQUE,
  Ikona         VARCHAR(60)  NOT NULL DEFAULT 'bi-tools',
  Imazhi        VARCHAR(255) NULL,
  Pershkrimi    VARCHAR(255) NULL,
  Aktive        TINYINT(1)   NOT NULL DEFAULT 1,
  KrijuarMe     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Profili profesional: një për çdo përdorues mjeshtër; mesatarja llogaritet nga triggerët
CREATE TABLE Mjeshtrit (
  ID_Mjeshtri        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Perdoruesi      INT UNSIGNED NOT NULL UNIQUE,
  ID_Kategoria       INT UNSIGNED NOT NULL,
  Profesioni         VARCHAR(120) NOT NULL,
  Biografia          TEXT         NULL,
  PervojaVite        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  Adresa             VARCHAR(255) NULL,
  Foto               VARCHAR(255) NULL,
  Cover              VARCHAR(255) NULL,
  Verifikuar         TINYINT(1)   NOT NULL DEFAULT 0,
  StatusiAprovimit   ENUM('pritje','aprovuar','refuzuar') NOT NULL DEFAULT 'pritje',
  VleresimiMesatar   DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  NumriVleresimeve   INT UNSIGNED NOT NULL DEFAULT 0,
  KrijuarMe          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PerditesuarMe      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_mjeshtri_perdoruesi FOREIGN KEY (ID_Perdoruesi) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_mjeshtri_kategoria FOREIGN KEY (ID_Kategoria) REFERENCES Kategorite(ID_Kategoria)
    ON DELETE RESTRICT,
  INDEX idx_mjeshtri_kategoria (ID_Kategoria),
  INDEX idx_mjeshtri_vleresimi (VleresimiMesatar),
  INDEX idx_mjeshtri_statusi (StatusiAprovimit, Verifikuar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shërbimet dhe çmimet e çdo mjeshtri
CREATE TABLE Sherbimet (
  ID_Sherbimi      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Mjeshtri      INT UNSIGNED NOT NULL,
  ID_Kategoria     INT UNSIGNED NOT NULL,
  Titulli          VARCHAR(150) NOT NULL,
  Pershkrimi       TEXT         NULL,
  Cmimi            DECIMAL(10,2) NOT NULL,
  KohezgjatjaOre   DECIMAL(4,1) NOT NULL DEFAULT 1.0,
  Aktiv            TINYINT(1)   NOT NULL DEFAULT 1,
  KrijuarMe        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_sherbimi_cmimi CHECK (Cmimi >= 0),
  CONSTRAINT fk_sherbimi_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE,
  CONSTRAINT fk_sherbimi_kategoria FOREIGN KEY (ID_Kategoria) REFERENCES Kategorite(ID_Kategoria)
    ON DELETE RESTRICT,
  INDEX idx_sherbimi_mjeshtri (ID_Mjeshtri, Aktiv, Cmimi),
  INDEX idx_sherbimi_kategoria (ID_Kategoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orari javor i punës: një rresht për ditë
CREATE TABLE Disponueshmeria (
  ID_Disponueshmeria  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Mjeshtri         INT UNSIGNED NOT NULL,
  DitaJaves           TINYINT UNSIGNED NOT NULL,   -- 1 = E hënë ... 7 = E diel
  OraNises            TIME NOT NULL,
  OraMbarimit         TIME NOT NULL,
  Aktive              TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT chk_dita CHECK (DitaJaves BETWEEN 1 AND 7),
  CONSTRAINT chk_orari CHECK (OraMbarimit > OraNises),
  UNIQUE KEY uk_disponueshmeria (ID_Mjeshtri, DitaJaves),
  CONSTRAINT fk_disponueshmeria_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rezervimet; Cmimi është çmimi i shërbimit në çastin e rezervimit
CREATE TABLE Rezervimet (
  ID_Rezervimi       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  Kodi               VARCHAR(20)  NOT NULL UNIQUE,
  ID_Klienti         INT UNSIGNED NOT NULL,
  ID_Mjeshtri        INT UNSIGNED NOT NULL,
  ID_Sherbimi        INT UNSIGNED NOT NULL,
  DataRezervimit     DATE         NOT NULL,
  OraRezervimit      TIME         NOT NULL,
  Adresa             VARCHAR(255) NOT NULL,
  Qyteti             VARCHAR(80)  NOT NULL,
  Pershkrimi         TEXT         NOT NULL,
  Cmimi              DECIMAL(10,2) NOT NULL,
  Statusi            ENUM('Në pritje','Pranuar','Refuzuar','Në proces','Përfunduar','Anuluar')
                     NOT NULL DEFAULT 'Në pritje',
  ShenimMjeshtri     VARCHAR(500) NULL,
  SkedariKonfirmimit VARCHAR(255) NULL,
  KrijuarMe          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PerditesuarMe      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rezervimi_klienti FOREIGN KEY (ID_Klienti) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_rezervimi_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE,
  CONSTRAINT fk_rezervimi_sherbimi FOREIGN KEY (ID_Sherbimi) REFERENCES Sherbimet(ID_Sherbimi)
    ON DELETE RESTRICT,
  INDEX idx_rezervimi_mjeshtri_data (ID_Mjeshtri, DataRezervimit, OraRezervimit),
  INDEX idx_rezervimi_klienti_statusi (ID_Klienti, Statusi),
  INDEX idx_rezervimi_statusi (Statusi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vlerësimet: më së shumti një për çdo rezervim
CREATE TABLE Vleresimet (
  ID_Vleresimi   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Rezervimi   INT UNSIGNED NOT NULL UNIQUE,
  ID_Klienti     INT UNSIGNED NOT NULL,
  ID_Mjeshtri    INT UNSIGNED NOT NULL,
  Yjet           TINYINT UNSIGNED NOT NULL,
  Komenti        TEXT NULL,
  KrijuarMe      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_yjet CHECK (Yjet BETWEEN 1 AND 5),
  CONSTRAINT fk_vleresimi_rezervimi FOREIGN KEY (ID_Rezervimi) REFERENCES Rezervimet(ID_Rezervimi)
    ON DELETE CASCADE,
  CONSTRAINT fk_vleresimi_klienti FOREIGN KEY (ID_Klienti) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_vleresimi_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE,
  INDEX idx_vleresimi_mjeshtri (ID_Mjeshtri, Yjet)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mesazhet mes përdoruesve
CREATE TABLE Mesazhet (
  ID_Mesazhi     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Derguesi    INT UNSIGNED NOT NULL,
  ID_Marresi     INT UNSIGNED NOT NULL,
  ID_Rezervimi   INT UNSIGNED NULL,
  Permbajtja     TEXT NOT NULL,
  Lexuar         TINYINT(1) NOT NULL DEFAULT 0,
  KrijuarMe      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mesazhi_derguesi FOREIGN KEY (ID_Derguesi) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_mesazhi_marresi FOREIGN KEY (ID_Marresi) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_mesazhi_rezervimi FOREIGN KEY (ID_Rezervimi) REFERENCES Rezervimet(ID_Rezervimi)
    ON DELETE SET NULL,
  INDEX idx_mesazhi_marresi_lexuar (ID_Marresi, Lexuar),
  INDEX idx_mesazhi_biseda (ID_Derguesi, ID_Marresi, KrijuarMe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mjeshtrat e preferuar të klientëve
CREATE TABLE TePreferuarit (
  ID_Preferenca  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Klienti     INT UNSIGNED NOT NULL,
  ID_Mjeshtri    INT UNSIGNED NOT NULL,
  KrijuarMe      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_te_preferuarit (ID_Klienti, ID_Mjeshtri),
  CONSTRAINT fk_preferuar_klienti FOREIGN KEY (ID_Klienti) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  CONSTRAINT fk_preferuar_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotot e portofolit të mjeshtrave
CREATE TABLE Galeria (
  ID_Galeria   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Mjeshtri  INT UNSIGNED NOT NULL,
  Titulli      VARCHAR(150) NOT NULL,
  Pershkrimi   VARCHAR(255) NULL,
  Skedari      VARCHAR(255) NOT NULL,
  KrijuarMe    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_galeria_mjeshtri FOREIGN KEY (ID_Mjeshtri) REFERENCES Mjeshtrit(ID_Mjeshtri)
    ON DELETE CASCADE,
  INDEX idx_galeria_mjeshtri (ID_Mjeshtri)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Auditimi: mbushet vetëm nga triggerët (seksioni 3)
CREATE TABLE HistorikuNdryshimeve (
  ID_Historiku      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  Tabela            VARCHAR(64)  NOT NULL,
  Veprimi           ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  ID_Regjistrimit   VARCHAR(64)  NOT NULL,
  VleratEMeparshme  TEXT NULL,
  VleratERe         TEXT NULL,
  Perdoruesi        VARCHAR(120) NOT NULL DEFAULT 'sistemi',
  KohaRegjistrimit  DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  INDEX idx_historiku_tabela (Tabela, Veprimi),
  INDEX idx_historiku_koha (KohaRegjistrimit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mesazhet nga formulari publik i kontaktit
CREATE TABLE Kontaktet (
  ID_Kontakti   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  Emri          VARCHAR(120) NOT NULL,
  Email         VARCHAR(120) NOT NULL,
  Telefoni      VARCHAR(25)  NULL,
  Subjekti      VARCHAR(150) NULL,
  Mesazhi       TEXT         NOT NULL,
  Statusi       ENUM('E re','E lexuar') NOT NULL DEFAULT 'E re',
  KrijuarMe     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_kontaktet_statusi (Statusi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Njoftimet e përdoruesve (zilja në header)
CREATE TABLE Njoftimet (
  ID_Njoftimi     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Perdoruesi   INT UNSIGNED NOT NULL,
  Lloji           ENUM('rezervim','mesazh','sistem','vleresim') NOT NULL DEFAULT 'sistem',
  Titulli         VARCHAR(150) NOT NULL,
  Permbajtja      VARCHAR(500) NULL,
  Lidhja          VARCHAR(255) NULL,
  Lexuar          TINYINT(1) NOT NULL DEFAULT 0,
  KrijuarMe       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_njoftimi_perdoruesi FOREIGN KEY (ID_Perdoruesi) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  INDEX idx_njoftimi_perdoruesi (ID_Perdoruesi, Lexuar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Token-at "Më mbaj të kyçur" (vetëm hash-i i validatorit)
CREATE TABLE RememberTokens (
  ID_Token       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ID_Perdoruesi  INT UNSIGNED NOT NULL,
  Selector       CHAR(24)  NOT NULL UNIQUE,
  ValidatorHash  CHAR(64)  NOT NULL,
  SkadonMe       DATETIME  NOT NULL,
  IP             VARCHAR(45) NULL,
  KrijuarMe      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_token_perdoruesi FOREIGN KEY (ID_Perdoruesi) REFERENCES Perdoruesit(ID_Perdoruesi)
    ON DELETE CASCADE,
  INDEX idx_token_skadimi (SkadonMe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 2. PROCEDURAT E RUAJTURA (STORED PROCEDURES)
-- ------------------------------------------------------------
DELIMITER $$

-- Kërkimi i mjeshtrave me filtra të kombinuara, renditje dhe paginim
CREATE PROCEDURE sp_kerko_mjeshtra(
  IN p_kerkimi          VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_kategoria        INT,
  IN p_qyteti           VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_cmim_min         DECIMAL(10,2),
  IN p_cmim_max         DECIMAL(10,2),
  IN p_vleresim_min     DECIMAL(3,2),
  IN p_pervoja_min      INT,
  IN p_disponueshem     TINYINT,
  IN p_vetem_verifikuar TINYINT,
  IN p_renditja         VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_offset           INT,
  IN p_limit            INT
)
BEGIN
  SELECT t.* FROM (
    SELECT m.ID_Mjeshtri, u.Emri, u.Mbiemri, CONCAT(u.Emri, ' ', u.Mbiemri) AS EmriPlote,
           m.Profesioni, m.PervojaVite, m.VleresimiMesatar, m.NumriVleresimeve, m.Verifikuar,
           m.Foto, m.Cover, u.Qyteti, k.ID_Kategoria, k.Emri AS Kategoria, k.Slug AS KategoriaSlug,
           (SELECT MIN(s.Cmimi) FROM Sherbimet s WHERE s.ID_Mjeshtri = m.ID_Mjeshtri AND s.Aktiv = 1) AS CmimiNisjes,
           EXISTS (SELECT 1 FROM Disponueshmeria d WHERE d.ID_Mjeshtri = m.ID_Mjeshtri AND d.Aktive = 1) AS EshteDisponueshem
    FROM Mjeshtrit m
    JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
    JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria
    WHERE m.StatusiAprovimit = 'aprovuar' AND u.Statusi = 'aktiv'
      AND (
        p_kerkimi IS NULL OR p_kerkimi = ''
        OR m.Profesioni LIKE CONCAT('%', p_kerkimi, '%')
        OR u.Emri LIKE CONCAT('%', p_kerkimi, '%')
        OR u.Mbiemri LIKE CONCAT('%', p_kerkimi, '%')
        OR CONCAT(u.Emri, ' ', u.Mbiemri) LIKE CONCAT('%', p_kerkimi, '%')
        OR k.Emri LIKE CONCAT('%', p_kerkimi, '%')
        OR m.Biografia LIKE CONCAT('%', p_kerkimi, '%')
        OR EXISTS (
          SELECT 1 FROM Sherbimet s2
          WHERE s2.ID_Mjeshtri = m.ID_Mjeshtri AND s2.Aktiv = 1
            AND (s2.Titulli LIKE CONCAT('%', p_kerkimi, '%') OR s2.Pershkrimi LIKE CONCAT('%', p_kerkimi, '%'))
        )
      )
      AND (
        p_kategoria IS NULL OR p_kategoria = 0
        OR m.ID_Kategoria = p_kategoria
        OR EXISTS (
          SELECT 1 FROM Sherbimet s3
          WHERE s3.ID_Mjeshtri = m.ID_Mjeshtri AND s3.Aktiv = 1 AND s3.ID_Kategoria = p_kategoria
        )
      )
      AND (p_qyteti IS NULL OR p_qyteti = '' OR u.Qyteti = p_qyteti)
      AND (p_vleresim_min IS NULL OR p_vleresim_min = 0 OR m.VleresimiMesatar >= p_vleresim_min)
      AND (p_pervoja_min IS NULL OR p_pervoja_min = 0 OR m.PervojaVite >= p_pervoja_min)
      AND (p_vetem_verifikuar IS NULL OR p_vetem_verifikuar = 0 OR m.Verifikuar = 1)
  ) t
  WHERE (p_cmim_min IS NULL OR p_cmim_min <= 0 OR t.CmimiNisjes >= p_cmim_min)
    AND (p_cmim_max IS NULL OR p_cmim_max <= 0 OR t.CmimiNisjes <= p_cmim_max)
    AND (p_disponueshem IS NULL OR p_disponueshem = 0 OR t.EshteDisponueshem = 1)
  ORDER BY
    CASE WHEN p_renditja = 'cmim_asc'  THEN COALESCE(t.CmimiNisjes, 999999) END ASC,
    CASE WHEN p_renditja = 'cmim_desc' THEN COALESCE(t.CmimiNisjes, 0) END DESC,
    CASE WHEN p_renditja = 'pervoja'   THEN t.PervojaVite END DESC,
    CASE WHEN p_renditja = 'vleresim'  THEN t.VleresimiMesatar END DESC,
    t.Verifikuar DESC, t.VleresimiMesatar DESC, t.NumriVleresimeve DESC, t.ID_Mjeshtri ASC
  LIMIT p_offset, p_limit;
END$$

-- Numërimi i rezultateve për paginim (përdor të njëjtat filtra)
CREATE PROCEDURE sp_numero_mjeshtra(
  IN p_kerkimi          VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_kategoria        INT,
  IN p_qyteti           VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_cmim_min         DECIMAL(10,2),
  IN p_cmim_max         DECIMAL(10,2),
  IN p_vleresim_min     DECIMAL(3,2),
  IN p_pervoja_min      INT,
  IN p_disponueshem     TINYINT,
  IN p_vetem_verifikuar TINYINT
)
BEGIN
  SELECT COUNT(*) AS Totali FROM (
    SELECT m.ID_Mjeshtri,
           (SELECT MIN(s.Cmimi) FROM Sherbimet s WHERE s.ID_Mjeshtri = m.ID_Mjeshtri AND s.Aktiv = 1) AS CmimiNisjes,
           EXISTS (SELECT 1 FROM Disponueshmeria d WHERE d.ID_Mjeshtri = m.ID_Mjeshtri AND d.Aktive = 1) AS EshteDisponueshem
    FROM Mjeshtrit m
    JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
    JOIN Kategorite k ON k.ID_Kategoria = m.ID_Kategoria
    WHERE m.StatusiAprovimit = 'aprovuar' AND u.Statusi = 'aktiv'
      AND (
        p_kerkimi IS NULL OR p_kerkimi = ''
        OR m.Profesioni LIKE CONCAT('%', p_kerkimi, '%')
        OR u.Emri LIKE CONCAT('%', p_kerkimi, '%')
        OR u.Mbiemri LIKE CONCAT('%', p_kerkimi, '%')
        OR CONCAT(u.Emri, ' ', u.Mbiemri) LIKE CONCAT('%', p_kerkimi, '%')
        OR k.Emri LIKE CONCAT('%', p_kerkimi, '%')
        OR m.Biografia LIKE CONCAT('%', p_kerkimi, '%')
        OR EXISTS (
          SELECT 1 FROM Sherbimet s2
          WHERE s2.ID_Mjeshtri = m.ID_Mjeshtri AND s2.Aktiv = 1
            AND (s2.Titulli LIKE CONCAT('%', p_kerkimi, '%') OR s2.Pershkrimi LIKE CONCAT('%', p_kerkimi, '%'))
        )
      )
      AND (
        p_kategoria IS NULL OR p_kategoria = 0
        OR m.ID_Kategoria = p_kategoria
        OR EXISTS (
          SELECT 1 FROM Sherbimet s3
          WHERE s3.ID_Mjeshtri = m.ID_Mjeshtri AND s3.Aktiv = 1 AND s3.ID_Kategoria = p_kategoria
        )
      )
      AND (p_qyteti IS NULL OR p_qyteti = '' OR u.Qyteti = p_qyteti)
      AND (p_vleresim_min IS NULL OR p_vleresim_min = 0 OR m.VleresimiMesatar >= p_vleresim_min)
      AND (p_pervoja_min IS NULL OR p_pervoja_min = 0 OR m.PervojaVite >= p_pervoja_min)
      AND (p_vetem_verifikuar IS NULL OR p_vetem_verifikuar = 0 OR m.Verifikuar = 1)
  ) t
  WHERE (p_cmim_min IS NULL OR p_cmim_min <= 0 OR t.CmimiNisjes >= p_cmim_min)
    AND (p_cmim_max IS NULL OR p_cmim_max <= 0 OR t.CmimiNisjes <= p_cmim_max)
    AND (p_disponueshem IS NULL OR p_disponueshem = 0 OR t.EshteDisponueshem = 1);
END$$

-- Krijimi i rezervimit me validim, kontroll konflikti dhe njoftim
CREATE PROCEDURE sp_krijo_rezervim(
  IN p_klienti       INT UNSIGNED,
  IN p_mjeshtri      INT UNSIGNED,
  IN p_sherbimi      INT UNSIGNED,
  IN p_data          DATE,
  IN p_ora           TIME,
  IN p_adresa        VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_qyteti        VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_pershkrimi    TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  OUT p_rezervimi_id INT UNSIGNED
)
BEGIN
  DECLARE v_cmimi DECIMAL(10,2);
  DECLARE v_aktiv TINYINT;
  DECLARE v_aprovuar VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_user_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_konflikt INT DEFAULT 0;
  DECLARE v_kodi VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_mjeshtri_user INT UNSIGNED;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT m.ID_Perdoruesi, m.StatusiAprovimit, u.Statusi
    INTO v_mjeshtri_user, v_aprovuar, v_user_status
  FROM Mjeshtrit m
  JOIN Perdoruesit u ON u.ID_Perdoruesi = m.ID_Perdoruesi
  WHERE m.ID_Mjeshtri = p_mjeshtri;

  IF v_mjeshtri_user IS NULL OR v_aprovuar <> 'aprovuar' OR v_user_status <> 'aktiv' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mjeshtri i zgjedhur nuk është i disponueshëm për rezervime.';
  END IF;

  SELECT s.Cmimi, s.Aktiv INTO v_cmimi, v_aktiv
  FROM Sherbimet s WHERE s.ID_Sherbimi = p_sherbimi AND s.ID_Mjeshtri = p_mjeshtri;

  IF v_cmimi IS NULL OR v_aktiv = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shërbimi i zgjedhur nuk është i disponueshëm për këtë mjeshtër.';
  END IF;

  IF p_data < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data e rezervimit nuk mund të jetë në të kaluarën.';
  END IF;

  START TRANSACTION;

  SELECT COUNT(*) INTO v_konflikt FROM Rezervimet
  WHERE ID_Mjeshtri = p_mjeshtri AND DataRezervimit = p_data AND OraRezervimit = p_ora
    AND Statusi IN ('Në pritje', 'Pranuar', 'Në proces')
  FOR UPDATE;

  IF v_konflikt > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mjeshtri ka tashmë një rezervim në këtë orar. Zgjidhni një orar tjetër.';
  END IF;

  SET v_kodi = CONCAT('HF-', UPPER(SUBSTRING(MD5(CONCAT(RAND(), NOW(6), p_klienti)), 1, 8)));

  INSERT INTO Rezervimet (Kodi, ID_Klienti, ID_Mjeshtri, ID_Sherbimi, DataRezervimit, OraRezervimit,
                          Adresa, Qyteti, Pershkrimi, Cmimi, Statusi)
  VALUES (v_kodi, p_klienti, p_mjeshtri, p_sherbimi, p_data, p_ora, p_adresa, p_qyteti,
          p_pershkrimi, v_cmimi, 'Në pritje');

  SET p_rezervimi_id = LAST_INSERT_ID();

  INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja)
  VALUES (v_mjeshtri_user, 'rezervim', 'Kërkesë e re rezervimi',
          CONCAT('Keni një kërkesë të re për datën ', DATE_FORMAT(p_data, '%d.%m.%Y'), ' (', v_kodi, ').'),
          'mjeshter/rezervimet.php');

  COMMIT;
END$$

-- Përditësimi i statusit me kontroll pronësie dhe kalimesh të lejuara
CREATE PROCEDURE sp_perditeso_statusin_rezervimit(
  IN p_rezervimi     INT UNSIGNED,
  IN p_statusi_i_ri  VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  IN p_perdoruesi    INT UNSIGNED,
  IN p_roli          VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
  DECLARE v_statusi_aktual VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_klienti INT UNSIGNED;
  DECLARE v_mjeshtri_user INT UNSIGNED;
  DECLARE v_kodi VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  DECLARE v_valid TINYINT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  SELECT r.Statusi, r.ID_Klienti, m.ID_Perdoruesi, r.Kodi
    INTO v_statusi_aktual, v_klienti, v_mjeshtri_user, v_kodi
  FROM Rezervimet r JOIN Mjeshtrit m ON m.ID_Mjeshtri = r.ID_Mjeshtri
  WHERE r.ID_Rezervimi = p_rezervimi;

  IF v_statusi_aktual IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Rezervimi nuk u gjet.';
  END IF;

  IF p_statusi_i_ri NOT IN ('Në pritje','Pranuar','Refuzuar','Në proces','Përfunduar','Anuluar') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Statusi i zgjedhur nuk është i vlefshëm.';
  END IF;

  IF p_roli = 'mjeshter' THEN
    IF p_perdoruesi <> v_mjeshtri_user THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nuk keni leje ta ndryshoni këtë rezervim.';
    END IF;
    IF (v_statusi_aktual = 'Në pritje' AND p_statusi_i_ri IN ('Pranuar', 'Refuzuar'))
       OR (v_statusi_aktual = 'Pranuar' AND p_statusi_i_ri IN ('Në proces', 'Përfunduar', 'Anuluar'))
       OR (v_statusi_aktual = 'Në proces' AND p_statusi_i_ri = 'Përfunduar') THEN
      SET v_valid = 1;
    END IF;
  ELSEIF p_roli = 'klient' THEN
    IF p_perdoruesi <> v_klienti THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nuk keni leje ta ndryshoni këtë rezervim.';
    END IF;
    IF v_statusi_aktual IN ('Në pritje', 'Pranuar') AND p_statusi_i_ri = 'Anuluar' THEN
      SET v_valid = 1;
    END IF;
  ELSEIF p_roli = 'admin' THEN
    IF p_statusi_i_ri <> v_statusi_aktual THEN
      SET v_valid = 1;
    END IF;
  END IF;

  IF v_valid = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ndryshimi i statusit nuk lejohet për gjendjen aktuale.';
  END IF;

  START TRANSACTION;

  UPDATE Rezervimet SET Statusi = p_statusi_i_ri WHERE ID_Rezervimi = p_rezervimi;

  IF p_roli = 'mjeshter' THEN
    INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja)
    VALUES (v_klienti, 'rezervim', CONCAT('Rezervimi u përditësua: ', p_statusi_i_ri),
            CONCAT('Rezervimi ', v_kodi, ' tani është "', p_statusi_i_ri, '".'), 'klient/rezervimet.php');
  ELSEIF p_roli = 'klient' THEN
    INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja)
    VALUES (v_mjeshtri_user, 'rezervim', CONCAT('Rezervimi u përditësua: ', p_statusi_i_ri),
            CONCAT('Rezervimi ', v_kodi, ' u anulua nga klienti.'), 'mjeshter/rezervimet.php');
  ELSE
    INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja)
    VALUES
      (v_klienti, 'rezervim', CONCAT('Rezervimi u përditësua: ', p_statusi_i_ri),
       CONCAT('Administratori e ndryshoi statusin e rezervimit ', v_kodi, ' në "', p_statusi_i_ri, '".'), 'klient/rezervimet.php'),
      (v_mjeshtri_user, 'rezervim', CONCAT('Rezervimi u përditësua: ', p_statusi_i_ri),
       CONCAT('Administratori e ndryshoi statusin e rezervimit ', v_kodi, ' në "', p_statusi_i_ri, '".'), 'mjeshter/rezervimet.php');
  END IF;

  COMMIT;
END$$

-- Statistikat e mjeshtrit (4 rezultate: përmbledhja, mujore, vlerësimet, shërbimet)
CREATE PROCEDURE sp_statistikat_mjeshtri(IN p_mjeshtri INT UNSIGNED)
BEGIN
  SELECT COUNT(*) AS Totali,
         COALESCE(SUM(Statusi = 'Në pritje'), 0)  AS NePritje,
         COALESCE(SUM(Statusi = 'Pranuar'), 0)    AS Pranuara,
         COALESCE(SUM(Statusi = 'Në proces'), 0)  AS NeProces,
         COALESCE(SUM(Statusi = 'Përfunduar'), 0) AS Perfunduara,
         COALESCE(SUM(Statusi = 'Refuzuar'), 0)   AS Refuzuara,
         COALESCE(SUM(Statusi = 'Anuluar'), 0)    AS Anuluara,
         COALESCE(SUM(CASE WHEN Statusi = 'Përfunduar' THEN Cmimi END), 0) AS TeArdhurat
  FROM Rezervimet WHERE ID_Mjeshtri = p_mjeshtri;

  SELECT DATE_FORMAT(DataRezervimit, '%Y-%m') AS Muaji,
         COUNT(*) AS Totali,
         COALESCE(SUM(CASE WHEN Statusi = 'Përfunduar' THEN Cmimi END), 0) AS TeArdhurat
  FROM Rezervimet
  WHERE ID_Mjeshtri = p_mjeshtri
    AND DataRezervimit >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
  GROUP BY DATE_FORMAT(DataRezervimit, '%Y-%m')
  ORDER BY Muaji;

  SELECT Yjet, COUNT(*) AS Numri FROM Vleresimet WHERE ID_Mjeshtri = p_mjeshtri GROUP BY Yjet ORDER BY Yjet;

  SELECT s.Titulli AS Sherbimi, COUNT(r.ID_Rezervimi) AS Numri
  FROM Sherbimet s
  LEFT JOIN Rezervimet r ON r.ID_Sherbimi = s.ID_Sherbimi AND r.Statusi = 'Përfunduar'
  WHERE s.ID_Mjeshtri = p_mjeshtri
  GROUP BY s.ID_Sherbimi, s.Titulli
  ORDER BY Numri DESC, s.Titulli
  LIMIT 6;
END$$

-- Statistikat e administratorit (4 rezultate)
CREATE PROCEDURE sp_statistikat_admin()
BEGIN
  SELECT (SELECT COUNT(*) FROM Perdoruesit) AS TotaliPerdoruesve,
         (SELECT COUNT(*) FROM Perdoruesit WHERE ID_Roli = 1) AS Klientet,
         (SELECT COUNT(*) FROM Mjeshtrit WHERE StatusiAprovimit = 'aprovuar') AS MjeshtraAprovuar,
         (SELECT COUNT(*) FROM Mjeshtrit WHERE StatusiAprovimit = 'pritje') AS MjeshtraNePritje,
         (SELECT COUNT(*) FROM Rezervimet) AS TotaliRezervimeve,
         (SELECT COUNT(*) FROM Rezervimet WHERE Statusi = 'Përfunduar') AS TePerfunduara,
         (SELECT COALESCE(SUM(Cmimi), 0) FROM Rezervimet WHERE Statusi = 'Përfunduar') AS TeArdhurat,
         (SELECT COALESCE(ROUND(AVG(Yjet), 2), 0) FROM Vleresimet) AS VleresimiMesatar,
         (SELECT COUNT(*) FROM Mesazhet) AS TotaliMesazheve,
         (SELECT COUNT(*) FROM HistorikuNdryshimeve) AS TotaliHistorikut;

  SELECT DATE_FORMAT(KrijuarMe, '%Y-%m') AS Muaji, COUNT(*) AS Totali,
         COALESCE(SUM(Statusi = 'Përfunduar'), 0) AS Perfunduara
  FROM Rezervimet
  WHERE KrijuarMe >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
  GROUP BY DATE_FORMAT(KrijuarMe, '%Y-%m') ORDER BY Muaji;

  SELECT DATE_FORMAT(KrijuarMe, '%Y-%m') AS Muaji, COUNT(*) AS Totali
  FROM Perdoruesit
  WHERE KrijuarMe >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
  GROUP BY DATE_FORMAT(KrijuarMe, '%Y-%m') ORDER BY Muaji;

  SELECT k.Emri AS Kategoria,
         COUNT(DISTINCT m.ID_Mjeshtri) AS Mjeshtra,
         COUNT(DISTINCT r.ID_Rezervimi) AS Rezervime
  FROM Kategorite k
  LEFT JOIN Mjeshtrit m ON m.ID_Kategoria = k.ID_Kategoria
  LEFT JOIN Sherbimet s ON s.ID_Kategoria = k.ID_Kategoria
  LEFT JOIN Rezervimet r ON r.ID_Sherbimi = s.ID_Sherbimi
  GROUP BY k.ID_Kategoria, k.Emri
  ORDER BY Rezervime DESC, Mjeshtra DESC, k.Emri
  LIMIT 9;
END$$

-- ------------------------------------------------------------
-- 3. TRIGGERAT - HISTORIKU I NDRYSHIMEVE (INSERT / UPDATE / DELETE)
-- ------------------------------------------------------------
DELIMITER ;

CREATE TRIGGER trg_rezervimet_ai AFTER INSERT ON Rezervimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Rezervimet', 'INSERT', NEW.ID_Rezervimi, NULL,
          JSON_OBJECT('Kodi', NEW.Kodi, 'ID_Klienti', NEW.ID_Klienti, 'ID_Mjeshtri', NEW.ID_Mjeshtri,
                      'Data', NEW.DataRezervimit, 'Ora', NEW.OraRezervimit, 'Cmimi', NEW.Cmimi, 'Statusi', NEW.Statusi),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_rezervimet_au AFTER UPDATE ON Rezervimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Rezervimet', 'UPDATE', NEW.ID_Rezervimi,
          JSON_OBJECT('Kodi', OLD.Kodi, 'Data', OLD.DataRezervimit, 'Ora', OLD.OraRezervimit, 'Cmimi', OLD.Cmimi, 'Statusi', OLD.Statusi),
          JSON_OBJECT('Kodi', NEW.Kodi, 'Data', NEW.DataRezervimit, 'Ora', NEW.OraRezervimit, 'Cmimi', NEW.Cmimi, 'Statusi', NEW.Statusi),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_rezervimet_ad AFTER DELETE ON Rezervimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Rezervimet', 'DELETE', OLD.ID_Rezervimi,
          JSON_OBJECT('Kodi', OLD.Kodi, 'ID_Klienti', OLD.ID_Klienti, 'Statusi', OLD.Statusi, 'Cmimi', OLD.Cmimi), NULL,
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_mjeshtrit_ai AFTER INSERT ON Mjeshtrit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Mjeshtrit', 'INSERT', NEW.ID_Mjeshtri, NULL,
          JSON_OBJECT('ID_Perdoruesi', NEW.ID_Perdoruesi, 'Profesioni', NEW.Profesioni, 'Verifikuar', NEW.Verifikuar,
                      'StatusiAprovimit', NEW.StatusiAprovimit),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_mjeshtrit_au AFTER UPDATE ON Mjeshtrit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Mjeshtrit', 'UPDATE', NEW.ID_Mjeshtri,
          JSON_OBJECT('Profesioni', OLD.Profesioni, 'PervojaVite', OLD.PervojaVite, 'Verifikuar', OLD.Verifikuar,
                      'StatusiAprovimit', OLD.StatusiAprovimit, 'VleresimiMesatar', OLD.VleresimiMesatar),
          JSON_OBJECT('Profesioni', NEW.Profesioni, 'PervojaVite', NEW.PervojaVite, 'Verifikuar', NEW.Verifikuar,
                      'StatusiAprovimit', NEW.StatusiAprovimit, 'VleresimiMesatar', NEW.VleresimiMesatar),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_mjeshtrit_ad AFTER DELETE ON Mjeshtrit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Mjeshtrit', 'DELETE', OLD.ID_Mjeshtri,
          JSON_OBJECT('ID_Perdoruesi', OLD.ID_Perdoruesi, 'Profesioni', OLD.Profesioni), NULL,
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_sherbimet_ai AFTER INSERT ON Sherbimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Sherbimet', 'INSERT', NEW.ID_Sherbimi, NULL,
          JSON_OBJECT('Titulli', NEW.Titulli, 'Cmimi', NEW.Cmimi, 'Aktiv', NEW.Aktiv, 'ID_Mjeshtri', NEW.ID_Mjeshtri),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_sherbimet_au AFTER UPDATE ON Sherbimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Sherbimet', 'UPDATE', NEW.ID_Sherbimi,
          JSON_OBJECT('Titulli', OLD.Titulli, 'Cmimi', OLD.Cmimi, 'Aktiv', OLD.Aktiv),
          JSON_OBJECT('Titulli', NEW.Titulli, 'Cmimi', NEW.Cmimi, 'Aktiv', NEW.Aktiv),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_sherbimet_ad AFTER DELETE ON Sherbimet FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Sherbimet', 'DELETE', OLD.ID_Sherbimi,
          JSON_OBJECT('Titulli', OLD.Titulli, 'Cmimi', OLD.Cmimi, 'ID_Mjeshtri', OLD.ID_Mjeshtri), NULL,
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_perdoruesit_ai AFTER INSERT ON Perdoruesit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Perdoruesit', 'INSERT', NEW.ID_Perdoruesi, NULL,
          JSON_OBJECT('Email', NEW.Email, 'Emri', NEW.Emri, 'Mbiemri', NEW.Mbiemri, 'ID_Roli', NEW.ID_Roli, 'Statusi', NEW.Statusi),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_perdoruesit_au AFTER UPDATE ON Perdoruesit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Perdoruesit', 'UPDATE', NEW.ID_Perdoruesi,
          JSON_OBJECT('Email', OLD.Email, 'Emri', OLD.Emri, 'Mbiemri', OLD.Mbiemri, 'ID_Roli', OLD.ID_Roli, 'Statusi', OLD.Statusi),
          JSON_OBJECT('Email', NEW.Email, 'Emri', NEW.Emri, 'Mbiemri', NEW.Mbiemri, 'ID_Roli', NEW.ID_Roli, 'Statusi', NEW.Statusi),
          COALESCE(@homefix_user_id, 'sistemi'));

CREATE TRIGGER trg_perdoruesit_ad AFTER DELETE ON Perdoruesit FOR EACH ROW
  INSERT INTO HistorikuNdryshimeve (Tabela, Veprimi, ID_Regjistrimit, VleratEMeparshme, VleratERe, Perdoruesi)
  VALUES ('Perdoruesit', 'DELETE', OLD.ID_Perdoruesi,
          JSON_OBJECT('Email', OLD.Email, 'Emri', OLD.Emri, 'Mbiemri', OLD.Mbiemri, 'ID_Roli', OLD.ID_Roli), NULL,
          COALESCE(@homefix_user_id, 'sistemi'));

-- ------------------------------------------------------------
-- 4. TRIGGERAT - LLOGARITJA AUTOMATIKE E VLERËSIMIT MESATAR
-- ------------------------------------------------------------

CREATE TRIGGER trg_vleresimet_ai AFTER INSERT ON Vleresimet FOR EACH ROW
  UPDATE Mjeshtrit m SET
    m.VleresimiMesatar = (SELECT COALESCE(ROUND(AVG(v.Yjet), 2), 0) FROM Vleresimet v WHERE v.ID_Mjeshtri = NEW.ID_Mjeshtri),
    m.NumriVleresimeve = (SELECT COUNT(*) FROM Vleresimet v WHERE v.ID_Mjeshtri = NEW.ID_Mjeshtri)
  WHERE m.ID_Mjeshtri = NEW.ID_Mjeshtri;

CREATE TRIGGER trg_vleresimet_au AFTER UPDATE ON Vleresimet FOR EACH ROW
  UPDATE Mjeshtrit m SET
    m.VleresimiMesatar = (SELECT COALESCE(ROUND(AVG(v.Yjet), 2), 0) FROM Vleresimet v WHERE v.ID_Mjeshtri = NEW.ID_Mjeshtri),
    m.NumriVleresimeve = (SELECT COUNT(*) FROM Vleresimet v WHERE v.ID_Mjeshtri = NEW.ID_Mjeshtri)
  WHERE m.ID_Mjeshtri = NEW.ID_Mjeshtri;

CREATE TRIGGER trg_vleresimet_ad AFTER DELETE ON Vleresimet FOR EACH ROW
  UPDATE Mjeshtrit m SET
    m.VleresimiMesatar = (SELECT COALESCE(ROUND(AVG(v.Yjet), 2), 0) FROM Vleresimet v WHERE v.ID_Mjeshtri = OLD.ID_Mjeshtri),
    m.NumriVleresimeve = (SELECT COUNT(*) FROM Vleresimet v WHERE v.ID_Mjeshtri = OLD.ID_Mjeshtri)
  WHERE m.ID_Mjeshtri = OLD.ID_Mjeshtri;

-- ------------------------------------------------------------
-- 5. TË DHËNAT FILLESTARE (SHEMBUJ NË SHQIP)
-- ------------------------------------------------------------

INSERT INTO Rolet (ID_Roli, Kodi, Emri) VALUES
  (1, 'klient', 'Klient'),
  (2, 'mjeshter', 'Mjeshtër'),
  (3, 'admin', 'Administrator');

-- Fjalëkalimet demo:
--   Admin:    Admin123!
--   Mjeshtër: Mjeshter123!
--   Klient:   Klient123!
INSERT INTO Perdoruesit (ID_Perdoruesi, ID_Roli, Emri, Mbiemri, Email, Telefoni, Fjalekalimi, Qyteti, Avatari, KrijuarMe) VALUES
  (1,  3, 'Dafina',    'Neziri', 'admin@homefix.al',        '+383 44 100 200', '$2y$10$.slJfT5pQqUMaCympcUR3.k0XhVN8t/qenSrNVyUKq8c9OwodU22m', 'Ferizaj', NULL, NOW() - INTERVAL 150 DAY),
  (2,  1, 'Liridona', 'Kelmendi', 'liridona@homefix.al',     '+383 49 223 344', '$2y$10$kssKw4Cbndu8CJiFqD/DIOMCh9CAijDPOv9vallPDBLJntd0g/6Ni', 'Prishtinë', NULL, NOW() - INTERVAL 120 DAY),
  (3,  1, 'Ardit',    'Bajrami',  'ardit.klient@homefix.al', '+383 44 555 666', '$2y$10$kssKw4Cbndu8CJiFqD/DIOMCh9CAijDPOv9vallPDBLJntd0g/6Ni', 'Prizren',   NULL, NOW() - INTERVAL 90 DAY),
  (4,  1, 'Sara',     'Leka',     'sara@homefix.al',         '+383 45 777 888', '$2y$10$kssKw4Cbndu8CJiFqD/DIOMCh9CAijDPOv9vallPDBLJntd0g/6Ni', 'Tiranë',    NULL, NOW() - INTERVAL 45 DAY),
  (5,  2, 'Besnik',   'Berisha',  'besnik@homefix.al',       '+383 44 301 401', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prishtinë', 'assets/images/craftsmen/mjeshter-1.jpg', NOW() - INTERVAL 145 DAY),
  (6,  2, 'Lirim',    'Gashi',    'lirim@homefix.al',        '+383 49 302 402', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prishtinë', 'assets/images/craftsmen/mjeshter-4.jpg', NOW() - INTERVAL 130 DAY),
  (7,  2, 'Agim',     'Morina',   'agim@homefix.al',         '+383 44 303 403', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prizren',   'assets/images/craftsmen/mjeshter-2.jpg', NOW() - INTERVAL 110 DAY),
  (8,  2, 'Driton',   'Krasniqi', 'driton@homefix.al',       '+383 49 304 404', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Gjakovë',   'assets/images/craftsmen/mjeshter-6.jpg', NOW() - INTERVAL 95 DAY),
  (9,  2, 'Erald',    'Hoti',     'erald@homefix.al',        '+383 44 305 405', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prizren',   'assets/images/craftsmen/mjeshter-3.jpg', NOW() - INTERVAL 80 DAY),
  (10, 2, 'Ilir',     'Dervishi', 'ilir@homefix.al',         '+383 49 306 406', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prishtinë', 'assets/images/craftsmen/mjeshter-5.jpg', NOW() - INTERVAL 8 DAY),
  (11, 2, 'Kujtim',   'Rexhepi',  'kujtim@homefix.al',       '+383 44 307 407', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Ferizaj',   'assets/images/craftsmen/mjeshter-7.jpg', NOW() - INTERVAL 65 DAY),
  (12, 2, 'Faton',    'Shala',    'faton@homefix.al',        '+383 49 308 408', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Prishtinë', 'assets/images/craftsmen/mjeshter-8.jpg', NOW() - INTERVAL 55 DAY),
  (13, 2, 'Gentian',  'Hoxha',    'gentian@homefix.al',      '+355 69 309 409', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Tiranë',    'assets/images/craftsmen/mjeshter-9.jpg', NOW() - INTERVAL 35 DAY),
  (14, 2, 'Blerta',   'Bytyqi',   'blerta@homefix.al',       '+383 45 310 410', '$2y$10$EOJzsyD.LdV/BI1QWtGu8O8MTJWcXMlMff2c5TdvXDRKS4G/nveua', 'Pejë',      'assets/images/craftsmen/mjeshter-10.jpg', NOW() - INTERVAL 22 DAY),
  (15, 1, 'Ermal',    'Mustafa',  'ermal@homefix.al',        '+383 44 611 711', '$2y$10$kssKw4Cbndu8CJiFqD/DIOMCh9CAijDPOv9vallPDBLJntd0g/6Ni', 'Ferizaj',   NULL, NOW() - INTERVAL 14 DAY)
  (16,  3, 'Besart',    'Abazi', 'admin1@homefix.al',        '+383 45 123 456', '$2y$10$9.p7So1O9o3hbvnt.aJvKuPU7BbEnkxgtZ29hcJdMNjMpfT7PCUW.', 'Gjilan', NULL, NOW() - INTERVAL 151 DAY),;

INSERT INTO Kategorite (ID_Kategoria, Emri, Slug, Ikona, Imazhi, Pershkrimi) VALUES
  (1, 'Elektricist',        'elektricist',       'bi-lightning-charge', 'assets/images/services/elektricist.jpg',       'Instalime elektrike, priza, panele dhe ndriçim i sigurt.'),
  (2, 'Hidraulik',          'hidraulik',         'bi-droplet-half',     'assets/images/services/hidraulik.jpg',         'Riparim rrjedhjesh, tubacione, banja dhe kuzhina.'),
  (3, 'Piktor',             'piktor',            'bi-brush',            'assets/images/services/piktor.jpg',            'Lyerje të brendshme dhe të jashtme me përfundim të pastër.'),
  (4, 'Murator',            'murator',           'bi-bricks',           'assets/images/services/murator.jpg',           'Suvatim, pllaka, mure dhe punime ndërtimore cilësore.'),
  (5, 'Montues mobiliesh',  'montues-mobiliesh', 'bi-box-seam',         'assets/images/services/montues-mobiliesh.jpg', 'Montim profesional i mobilieve, dollapëve dhe rafteve.'),
  (6, 'Teknik klimatizimi', 'klimatizimi',       'bi-thermometer-snow', 'assets/images/services/klimatizimi.jpg',       'Montim, servis, pastrim dhe riparim i klimatizuesve.'),
  (7, 'Renovime',           'renovime',          'bi-house-gear',       'assets/images/services/renovime.jpg',          'Renovime të plota të banesës, banjës dhe kuzhinës.'),
  (8, 'Pastrim',            'pastrim',           'bi-stars',            'assets/images/services/pastrim.jpg',           'Pastrim profesional i thellë dhe pastrim pas punimeve.'),
  (9, 'Marangoz',           'marangoz',          'bi-tree',             'assets/images/services/marangoz.jpg',          'Punime me dru, dyer, dritare dhe mobilie me porosi.');

INSERT INTO Mjeshtrit (ID_Mjeshtri, ID_Perdoruesi, ID_Kategoria, Profesioni, Biografia, PervojaVite, Adresa, Foto, Cover, Verifikuar, StatusiAprovimit, KrijuarMe) VALUES
  (1,  5,  1, 'Elektricist i licencuar', 'Me mbi 12 vite përvojë në instalime elektrike për banesa dhe objekte afariste. Punoj sipas standardeve evropiane të sigurisë dhe ofroj garanci për çdo ndërhyrje.', 12, 'Rr. Agim Ramadani 22, Prishtinë', 'assets/images/craftsmen/mjeshter-1.jpg', 'assets/images/portfolio/projekt-5.jpg', 1, 'aprovuar', NOW() - INTERVAL 145 DAY),
  (2,  6,  2, 'Hidraulik profesionist', 'I specializuar në riparimin e rrjedhjeve të ujit, montimin e banjave, bojlerëve dhe kuzhinave moderne. Ndërhyrje e shpejtë, e saktë dhe e pastër.', 9, 'Rr. Nëna Terezë 14, Prishtinë', 'assets/images/craftsmen/mjeshter-4.jpg', 'assets/images/portfolio/projekt-6.jpg', 1, 'aprovuar', NOW() - INTERVAL 130 DAY),
  (3,  7,  9, 'Marangoz dhe punues druri', 'Realizoj dollapë, dyer dhe mobilie me porosi nga dru natyror, si dhe riparime të dyerve e dritareve. Çdo detaj punohet me kujdes dhe precizion.', 15, 'Rr. Ilir Konushevci 5, Prizren', 'assets/images/craftsmen/mjeshter-2.jpg', 'assets/images/portfolio/projekt-7.jpg', 1, 'aprovuar', NOW() - INTERVAL 110 DAY),
  (4,  8,  4, 'Murator dhe vendosës pllakash', 'Suvatim, vendosje pllakash qeramike dhe punime murature. Ekip i përkushtuar me përvojë 20-vjeçare në shtëpi dhe banesa.', 20, 'Rr. Zahir Pajaziti 9, Gjakovë', 'assets/images/craftsmen/mjeshter-6.jpg', 'assets/images/portfolio/projekt-1.jpg', 1, 'aprovuar', NOW() - INTERVAL 95 DAY),
  (5,  9,  3, 'Piktor i brendshëm dhe fasadash', 'Lyerje të brendshme, teknika dekorative dhe fasada me ngjyra ekologjike pa erë. Mbrojtje e plotë e mobilieve dhe pastërti pas punës.', 7, 'Rr. Shadërvani 3, Prizren', 'assets/images/craftsmen/mjeshter-3.jpg', 'assets/images/portfolio/projekt-4.jpg', 1, 'aprovuar', NOW() - INTERVAL 80 DAY),
  (6,  10, 6, 'Teknik klimatizimi (në pritje)', 'Montim, servis dhe mbushje gazi për të gjitha markat kryesore të klimatizuesve dhe pompave termike.', 6, 'Rr. Dardania 40, Prishtinë', 'assets/images/craftsmen/mjeshter-5.jpg', 'assets/images/portfolio/projekt-3.jpg', 0, 'pritje', NOW() - INTERVAL 8 DAY),
  (7,  11, 7, 'Specialist renovimesh të plota', 'Udhëheq projekte renovimi me çelësa në dorë për banesa, kuzhina dhe banja. Respektojmë afatet, buxhetin dhe cilësinë e materialeve.', 14, 'Rr. Dëshmorët e Kombit 18, Ferizaj', 'assets/images/craftsmen/mjeshter-7.jpg', 'assets/images/portfolio/projekt-9.jpg', 1, 'aprovuar', NOW() - INTERVAL 65 DAY),
  (8,  12, 5, 'Montues profesional mobiliesh', 'Montim i shpejtë dhe i sigurt i kuzhinave, garderobave, krevateve, rafteve dhe mobilieve të zyrës me vegla profesionale.', 8, 'Rr. B, Hyrja 4, Prishtinë', 'assets/images/craftsmen/mjeshter-8.jpg', 'assets/images/portfolio/projekt-8.jpg', 1, 'aprovuar', NOW() - INTERVAL 55 DAY),
  (9,  13, 6, 'Teknik ngrohjeje dhe klimatizimi', 'I certifikuar për instalim, mirëmbajtje sezonale dhe riparim të sistemeve inverter, kondicionerëve dhe ngrohjes qendrore.', 11, 'Rr. Myslym Shyri 42, Tiranë', 'assets/images/craftsmen/mjeshter-9.jpg', 'assets/images/services/klimatizimi.jpg', 1, 'aprovuar', NOW() - INTERVAL 35 DAY),
  (10, 14, 8, 'Specialiste pastrimi profesional', 'Pastrim i thellë për banesa, shtëpi, zyra dhe pastrim pas renovimeve me produkte ekologjike dhe pajisje moderne.', 5, 'Rr. Mbretëresha Teutë 11, Pejë', 'assets/images/craftsmen/mjeshter-10.jpg', 'assets/images/portfolio/projekt-10.jpg', 1, 'aprovuar', NOW() - INTERVAL 22 DAY);

INSERT INTO Sherbimet (ID_Sherbimi, ID_Mjeshtri, ID_Kategoria, Titulli, Pershkrimi, Cmimi, KohezgjatjaOre) VALUES
  (1,  1,  1, 'Instalim i prizave dhe çelësave', 'Instalim i prizave dhe çelësave të rinj me kabllo të certifikuara.', 25.00, 1.0),
  (2,  1,  1, 'Riparim i instalimit elektrik', 'Diagnostikimi dhe riparimi i defekteve në rrjetin elektrik.', 40.00, 1.5),
  (3,  1,  1, 'Montim i ndriçimit LED', 'Montim i llambave, shiritave LED dhe sensorëve të lëvizjes.', 30.00, 1.0),
  (4,  1,  1, 'Kontroll i panelit elektrik', 'Inspektim i plotë i panelit, automatëve dhe siguresave.', 35.00, 1.0),
  (5,  2,  2, 'Riparim i rrjedhjes së ujit', 'Riparim i rrjedhjeve në tubacione, rubinet, lavaman dhe WC.', 30.00, 1.0),
  (6,  2,  2, 'Montim i pajisjeve të banjës', 'Montim i plotë i sanitarive: WC, lavaman, kabinë dushi dhe bojler.', 60.00, 3.0),
  (7,  2,  2, 'Pastrim i kanalizimeve', 'Zhbllokim dhe pastrim i kanalizimeve me pajisje profesionale.', 45.00, 1.5),
  (8,  3,  9, 'Montim i dollapëve prej druri', 'Montim i dollapëve dhe sirtarëve, duke përfshirë nivelimin e saktë.', 35.00, 2.0),
  (9,  3,  9, 'Riparim i dyerve dhe dritareve', 'Rregullim i dyerve, menteshave, bravave dhe mbylljeve.', 25.00, 1.0),
  (10, 3,  5, 'Montim mobiliesh me porosi', 'Montim i mobilieve të dhomës së gjumit dhe ndenjës.', 30.00, 1.5),
  (11, 4,  4, 'Suvatim i mureve', 'Suvatim i mureve të brendshme me materiale cilësore.', 28.00, 2.0),
  (12, 4,  4, 'Vendosje e pllakave', 'Vendosje dhe nivelim i pllakave në banjë dhe kuzhinë.', 32.00, 2.0),
  (13, 4,  7, 'Renovim i plotë i banjës', 'Renovim i plotë: pllaka, hidroizolim dhe përfundime moderne.', 450.00, 8.0),
  (14, 5,  3, 'Lyerje e dhomës', 'Lyerje e një dhome deri në 20 m² me dy shtresa boje.', 120.00, 3.0),
  (15, 5,  3, 'Lyerje e apartamentit', 'Lyerje e plotë e apartamentit deri në 70 m².', 350.00, 8.0),
  (16, 5,  3, 'Lyerje e fasadës', 'Lyerje e fasadës së jashtme me bojë rezistente ndaj motit.', 500.00, 10.0),
  (17, 6,  6, 'Servis i klimatizimit', 'Pastrim filtrash, kontroll i gazit dhe testim funksional.', 45.00, 1.0),
  (18, 6,  6, 'Montim i klimatizimit', 'Montim i njësisë së brendshme dhe të jashtme.', 80.00, 2.5),
  (19, 7,  7, 'Renovim i kuzhinës', 'Riorganizim, pllaka, ndriçim dhe përgatitje për kuzhinë të re.', 380.00, 8.0),
  (20, 7,  7, 'Konsulencë dhe preventiv renovimi', 'Matje në terren dhe plan i detajuar i kostove të renovimit.', 40.00, 1.5),
  (21, 8,  5, 'Montim i garderobës dhe krevatit', 'Montim i plotë i mobilieve të paketuara sipas udhëzimeve.', 28.00, 2.0),
  (22, 8,  5, 'Montim i rafteve dhe komodës TV', 'Fiksim i sigurt në mur me nivelim lazerik.', 22.00, 1.0),
  (23, 9,  6, 'Servis sezonal i kondicionerit', 'Dezinfektim, pastrim i thellë i filtrave dhe kontroll presioni.', 35.00, 1.0),
  (24, 9,  6, 'Instalim i kondicionerit inverter', 'Instalim i plotë me vakumim dhe testim të ftohjes/ngrohjes.', 75.00, 2.5),
  (25, 10, 8, 'Pastrim i thellë i banesës', 'Pastrim i plotë i kuzhinës, banjës, dritareve dhe dyshemeve.', 45.00, 3.0),
  (26, 10, 8, 'Pastrim pas renovimit', 'Largim i pluhurit të ndërtimit dhe shkëlqim i çdo sipërfaqeje.', 85.00, 5.0);

-- Orari i punës: E hënë - E premte (08:00 - 17:00)
INSERT INTO Disponueshmeria (ID_Mjeshtri, DitaJaves, OraNises, OraMbarimit)
SELECT m.ID_Mjeshtri, d.dita, '08:00:00', '17:00:00'
FROM Mjeshtrit m
CROSS JOIN (SELECT 1 AS dita UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) d;

-- E shtunë për shumicën e mjeshtrave (09:00 - 14:00)
INSERT INTO Disponueshmeria (ID_Mjeshtri, DitaJaves, OraNises, OraMbarimit)
SELECT m.ID_Mjeshtri, 6, '09:00:00', '14:00:00' FROM Mjeshtrit m WHERE m.ID_Mjeshtri IN (1, 2, 3, 4, 7, 8, 9, 10);

-- Rezervimet e shembullit (të shpërndara në 6 muajt e fundit + të ardhshme)
INSERT INTO Rezervimet (ID_Rezervimi, Kodi, ID_Klienti, ID_Mjeshtri, ID_Sherbimi, DataRezervimit, OraRezervimit, Adresa, Qyteti, Pershkrimi, Cmimi, Statusi, ShenimMjeshtri, KrijuarMe) VALUES
  (1,  'HF-100001', 2,  2,  5,  CURDATE() + INTERVAL 2 DAY,   '10:00:00', 'Rr. Nëna Terezë 14',      'Prishtinë', 'Rrjedhje uji nën lavamanin e kuzhinës.', 30.00, 'Pranuar', 'Do të sjell pjesët e nevojshme.', NOW() - INTERVAL 2 DAY),
  (2,  'HF-100002', 2,  1,  1,  CURDATE() - INTERVAL 10 DAY,  '09:00:00', 'Rr. Agim Ramadani 22',    'Prishtinë', 'Instalim i katër prizave të reja në dhomën e fjetjes.', 25.00, 'Përfunduar', 'U testuan të gjitha prizat.', NOW() - INTERVAL 12 DAY),
  (3,  'HF-100003', 3,  5,  14, CURDATE() + INTERVAL 5 DAY,   '09:00:00', 'Rr. Shadërvani 8',        'Prizren',   'Lyerje e dhomës së ndenjës, rreth 20 m².', 120.00, 'Në pritje', NULL, NOW() - INTERVAL 1 DAY),
  (4,  'HF-100004', 3,  5,  15, CURDATE() - INTERVAL 34 DAY,  '08:00:00', 'Rr. Shadërvani 8',        'Prizren',   'Lyerje e apartamentit para hyrjes së re.', 350.00, 'Përfunduar', NULL, NOW() - INTERVAL 36 DAY),
  (5,  'HF-100005', 4,  3,  8,  CURDATE(),                    '08:00:00', 'Rr. Ilir Konushevci 17',  'Prizren',   'Montimi i dollapëve në kuzhinë (6 module).', 35.00, 'Në proces', 'Punë në vazhdim.', NOW() - INTERVAL 3 DAY),
  (6,  'HF-100006', 4,  4,  11, CURDATE() - INTERVAL 20 DAY,  '10:00:00', 'Rr. Zahir Pajaziti 3',    'Gjakovë',   'Suvatim i murit të dhomës.', 28.00, 'Anuluar', NULL, NOW() - INTERVAL 22 DAY),
  (7,  'HF-100007', 2,  9,  24, CURDATE() + INTERVAL 7 DAY,   '12:00:00', 'Rr. Nëna Terezë 14',      'Prishtinë', 'Instalim i kondicionerit në dhomën e ndenjës.', 75.00, 'Refuzuar', 'Nuk kam termin të lirë në këtë datë.', NOW() - INTERVAL 4 DAY),
  (8,  'HF-100008', 2,  1,  3,  CURDATE() - INTERVAL 65 DAY,  '14:00:00', 'Rr. Agim Ramadani 22',    'Prishtinë', 'Montim i ndriçimit LED në korridor dhe kuzhinë.', 30.00, 'Përfunduar', NULL, NOW() - INTERVAL 68 DAY),
  (9,  'HF-100009', 15, 1,  4,  CURDATE() + INTERVAL 4 DAY,   '11:00:00', 'Rr. Bregu i Diellit 7',   'Prishtinë', 'Kontroll i panelit elektrik dhe ndërrim i dy siguresave.', 35.00, 'Në pritje', NULL, NOW() - INTERVAL 1 DAY),
  (10, 'HF-100010', 4,  5,  16, CURDATE() - INTERVAL 95 DAY,  '08:00:00', 'Rr. Shadërvani 2',        'Prizren',   'Lyerje e fasadës së shtëpisë familjare.', 500.00, 'Përfunduar', NULL, NOW() - INTERVAL 98 DAY),
  (11, 'HF-100011', 3,  4,  12, CURDATE() - INTERVAL 18 DAY,  '11:00:00', 'Rr. Zahir Pajaziti 9',    'Gjakovë',   'Vendosje e pllakave të reja në banjë.', 32.00, 'Përfunduar', NULL, NOW() - INTERVAL 20 DAY),
  (12, 'HF-100012', 15, 2,  6,  CURDATE() - INTERVAL 42 DAY,  '09:00:00', 'Rr. Dardania 15',         'Prishtinë', 'Montim i lavamanit dhe kabinës së dushit.', 60.00, 'Përfunduar', NULL, NOW() - INTERVAL 45 DAY),
  (13, 'HF-100013', 2,  8,  21, CURDATE() - INTERVAL 25 DAY,  '13:00:00', 'Rr. Nëna Terezë 14',      'Prishtinë', 'Montim i garderobës me tri dyer dhe krevatit.', 28.00, 'Përfunduar', NULL, NOW() - INTERVAL 27 DAY),
  (14, 'HF-100014', 4,  9,  23, CURDATE() - INTERVAL 125 DAY, '10:00:00', 'Rr. Myslym Shyri 19',     'Tiranë',    'Servis sezonal dhe pastrim i dy kondicionerëve.', 35.00, 'Përfunduar', NULL, NOW() - INTERVAL 128 DAY),
  (15, 'HF-100015', 15, 7,  19, CURDATE() - INTERVAL 72 DAY,  '08:00:00', 'Rr. Rexhep Bislimi 6',    'Ferizaj',   'Renovim i kuzhinës para montimit të mobilieve.', 380.00, 'Përfunduar', NULL, NOW() - INTERVAL 75 DAY),
  (16, 'HF-100016', 3,  10, 25, CURDATE() - INTERVAL 6 DAY,   '09:00:00', 'Rr. Mbretëresha Teutë 4', 'Pejë',      'Pastrim i thellë i banesës 85 m².', 45.00, 'Përfunduar', NULL, NOW() - INTERVAL 8 DAY),
  (17, 'HF-100017', 2,  3,  9,  CURDATE() - INTERVAL 140 DAY, '15:00:00', 'Rr. Agim Ramadani 22',    'Prishtinë', 'Rregullim i derës së hyrjes dhe menteshave.', 25.00, 'Përfunduar', NULL, NOW() - INTERVAL 142 DAY);

INSERT INTO Vleresimet (ID_Rezervimi, ID_Klienti, ID_Mjeshtri, Yjet, Komenti, KrijuarMe) VALUES
  (2,  2,  1,  5, 'Punë shumë e pastër, e shpejtë dhe profesionale. Besniku i shpjegoi të gjitha me kujdes. E rekomandoj!', NOW() - INTERVAL 9 DAY),
  (4,  3,  5,  5, 'Lyerja u krye me përpikëri dhe brenda afatit. Banesa mbeti e pastër pas punës.', NOW() - INTERVAL 32 DAY),
  (8,  2,  1,  5, 'Ndriçimi LED në korridor doli i mrekullueshëm. Mjeshtër shumë korrekt dhe i besueshëm.', NOW() - INTERVAL 63 DAY),
  (10, 4,  5,  5, 'Fasada e shtëpisë u rinovua shkëlqyeshëm. Ekip i organizuar dhe çmim transparent.', NOW() - INTERVAL 92 DAY),
  (11, 3,  4,  4, 'Pllakat u vendosën drejt dhe me përfundim shumë të mirë. Komunikim i rregullt.', NOW() - INTERVAL 16 DAY),
  (12, 15, 2,  5, 'Lirimi erdhi në kohë dhe e montoi banjën pa asnjë problem. Shumë i kënaqur me shërbimin!', NOW() - INTERVAL 40 DAY),
  (13, 2,  8,  5, 'Garderoba dhe krevati u montuan për më pak se dy orë, shumë fort dhe pa asnjë gërvishtje.', NOW() - INTERVAL 23 DAY),
  (14, 4,  9,  5, 'Servis i plotë dhe i kujdesshëm. Kondicionerët tani punojnë si të rinj.', NOW() - INTERVAL 122 DAY),
  (15, 15, 7,  5, 'Renovimi i kuzhinës përfundoi saktësisht sipas planit dhe buxhetit të rënë dakord.', NOW() - INTERVAL 70 DAY),
  (16, 3,  10, 5, 'Banesa shkëlqente! Blerta dhe ekipi përdorën produkte cilësore dhe ishin shumë të sjellshëm.', NOW() - INTERVAL 5 DAY);
-- Shënim: Rezervimi #17 (Liridona -> Agim) është i përfunduar pa vlerësim që klienti demo të mund ta testojë lënien e vlerësimit!

INSERT INTO Mesazhet (ID_Derguesi, ID_Marresi, ID_Rezervimi, Permbajtja, Lexuar, KrijuarMe) VALUES
  (2, 6, 1, 'Përshëndetje Lirim! A mund të konfirmoni ardhjen në orën 10:00?', 1, NOW() - INTERVAL 2 DAY),
  (6, 2, 1, 'Përshëndetje Liridona! Po, do të jem aty me kohë.', 1, NOW() - INTERVAL 2 DAY + INTERVAL 1 HOUR),
  (2, 6, 1, 'Faleminderit! Ju lutem sillni edhe pjesët e nevojshme për sifonin.', 1, NOW() - INTERVAL 1 DAY),
  (6, 2, 1, 'Sigurisht, i kam gati. Do t''ju njoftoj kur të nisem.', 0, NOW() - INTERVAL 3 HOUR),
  (3, 9, 3, 'Përshëndetje Erald, a keni disponueshmëri për lyerjen e dhomës javën tjetër?', 1, NOW() - INTERVAL 1 DAY),
  (9, 3, 3, 'Po, orari 09:00 është i lirë. E shoh kërkesën tuaj dhe e konfirmoj menjëherë.', 0, NOW() - INTERVAL 20 MINUTE),
  (15, 5, 9, 'Përshëndetje Besnik! Dërgova kërkesën për kontrollin e panelit elektrik.', 0, NOW() - INTERVAL 2 HOUR);

INSERT INTO TePreferuarit (ID_Klienti, ID_Mjeshtri) VALUES
  (2, 1), (2, 2), (2, 8), (3, 5), (3, 10), (4, 9), (15, 7);

INSERT INTO Galeria (ID_Mjeshtri, Titulli, Pershkrimi, Skedari) VALUES
  (1,  'Panel elektrik i rinovuar', 'Zëvendësim i plotë i panelit dhe siguresave në banesë.', 'assets/images/portfolio/projekt-5.jpg'),
  (1,  'Ndriçim modern kuzhine', 'Instalim LED i integruar nën dollapë.', 'assets/images/portfolio/projekt-9.jpg'),
  (2,  'Instalim tubacionesh dhe ngrohjeje', 'Tubacione të reja me izolim dhe testim presioni.', 'assets/images/portfolio/projekt-6.jpg'),
  (2,  'Kuzhinë me rrjet të ri uji', 'Montim i lavamanit dhe rubinetit modern.', 'assets/images/portfolio/projekt-1.jpg'),
  (3,  'Punime druri me porosi', 'Përpunim i elementeve prej druri natyror në punëtori.', 'assets/images/portfolio/projekt-7.jpg'),
  (3,  'Montim menteshash dhe dyersh', 'Rregullim preciz i dyerve të brendshme.', 'assets/images/portfolio/projekt-8.jpg'),
  (4,  'Renovim i hapësirës së brendshme', 'Pllakim dhe përfundim i pastër i sipërfaqeve.', 'assets/images/portfolio/projekt-1.jpg'),
  (4,  'Kuzhinë e përfunduar', 'Suvatim dhe përgatitje e mureve.', 'assets/images/portfolio/projekt-2.jpg'),
  (5,  'Lyerje dekorative e murit', 'Përfundim mat me bojë ekologjike.', 'assets/images/portfolio/projekt-4.jpg'),
  (5,  'Përgatitje dhe lyerje e brendshme', 'Mbrojtje profesionale gjatë renovimit.', 'assets/images/portfolio/projekt-3.jpg'),
  (5,  'Apartament i ndritshëm', 'Lyerje e plotë në tone të bardha e të ngrohta.', 'assets/images/portfolio/projekt-2.jpg'),
  (6,  'Montim klimatizimi', 'Montim i njësisë së jashtme dhe të brendshme.', 'assets/images/services/klimatizimi.jpg'),
  (7,  'Kuzhinë moderne e renovuar', 'Renovim i plotë me elemente druri dhe ndriçim natyral.', 'assets/images/portfolio/projekt-9.jpg'),
  (8,  'Montim i saktë i mobilieve', 'Fiksim i dollapëve dhe rafteve me vegla profesionale.', 'assets/images/portfolio/projekt-8.jpg'),
  (9,  'Mirëmbajtje e sistemit inverter', 'Servis i rregullt sezonal për efikasitet maksimal.', 'assets/images/services/klimatizimi.jpg'),
  (10, 'Pastrim i detajuar i banjës', 'Dezinfektim dhe pastrim me produkte ekologjike.', 'assets/images/portfolio/projekt-10.jpg');

INSERT INTO Njoftimet (ID_Perdoruesi, Lloji, Titulli, Permbajtja, Lidhja, Lexuar, KrijuarMe) VALUES
  (2, 'rezervim', 'Rezervimi u pranua', 'Lirim Gashi e pranoi rezervimin HF-100001.', 'klient/rezervimet.php', 0, NOW() - INTERVAL 2 DAY),
  (2, 'mesazh',   'Mesazh i ri nga Lirim Gashi', 'Sigurisht, i kam gati. Do t''ju njoftoj kur të nisem.', 'mesazhet.php?with=6', 0, NOW() - INTERVAL 3 HOUR),
  (2, 'sistem',   'Mirë se erdhët në HOMEFIX', 'Filloni duke kërkuar mjeshtrin e duhur për shtëpinë tuaj.', 'kerko.php', 1, NOW() - INTERVAL 120 DAY),
  (5, 'rezervim', 'Kërkesë e re rezervimi', 'Keni një kërkesë të re nga Ermal Mustafa (HF-100009).', 'mjeshter/rezervimet.php', 0, NOW() - INTERVAL 1 DAY),
  (5, 'sistem',   'Profili u verifikua', 'Profili juaj profesional u verifikua nga administratori.', 'mjeshter/profili.php', 1, NOW() - INTERVAL 140 DAY),
  (6, 'mesazh',   'Mesazh i ri', 'Keni një mesazh nga Liridona Kelmendi.', 'mesazhet.php?with=2', 0, NOW() - INTERVAL 1 DAY),
  (9, 'vleresim', 'Vlerësim i ri 5 yje', 'Keni marrë një vlerësim të ri nga klienti juaj.', 'mjeshter/statistikat.php#vleresimet', 0, NOW() - INTERVAL 32 DAY),
  (1, 'sistem',   'Mjeshtër i ri në pritje', 'Ilir Dervishi pret aprovimin e profilit profesional.', 'admin/index.php', 0, NOW() - INTERVAL 8 DAY);

INSERT INTO Kontaktet (Emri, Email, Telefoni, Subjekti, Mesazhi, Statusi) VALUES
  ('Blerim Shala', 'blerim@shembull.al', '+383 44 999 111', 'Pyetje për çmimet', 'A ofroni çmime fikse për renovimin e plotë të banjës?', 'E re'),
  ('Vjosa Ademi',  'vjosa@shembull.al',  '+383 49 888 222', 'Bashkohu si mjeshtër', 'Jam elektriciste me 5 vite përvojë. Si mund të verifikohem në platformë?', 'E lexuar'),
  ('Dardan Gega',  'dardan@shembull.al', '+355 68 444 555', 'Pyetje e përgjithshme', 'A mbuloni edhe qytetin e Durrësit për shërbime hidraulike?', 'E re');

-- ------------------------------------------------------------
-- Fund i skriptit. Llogaritë demonstrative:
--   Admin:    admin@homefix.al     / Admin123!
--   Mjeshtër: besnik@homefix.al    / Mjeshter123!
--   Klient:   liridona@homefix.al  / Klient123!
-- ------------------------------------------------------------
