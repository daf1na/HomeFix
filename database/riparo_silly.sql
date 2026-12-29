-- ============================================================
--  HOMEFIX - Riparon databazën ekzistuese në hosting (Silly Development)
--  NUK fshin asnjë rresht të dhënash. Mund të ekzekutohet disa herë.
--  Rregullon: emrat e tabelave me shkronja të vogla (eksport nga Windows), collation,
--  procedurat e kërkimit/filtrave dhe triggerat që mungojnë.
--  Bëni një backup para se ta ekzekutoni.
-- ============================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP TRIGGER IF EXISTS trg_rezervimet_ai;
DROP TRIGGER IF EXISTS trg_rezervimet_au;
DROP TRIGGER IF EXISTS trg_rezervimet_ad;
DROP TRIGGER IF EXISTS trg_mjeshtrit_ai;
DROP TRIGGER IF EXISTS trg_mjeshtrit_au;
DROP TRIGGER IF EXISTS trg_mjeshtrit_ad;
DROP TRIGGER IF EXISTS trg_sherbimet_ai;
DROP TRIGGER IF EXISTS trg_sherbimet_au;
DROP TRIGGER IF EXISTS trg_sherbimet_ad;
DROP TRIGGER IF EXISTS trg_perdoruesit_ai;
DROP TRIGGER IF EXISTS trg_perdoruesit_au;
DROP TRIGGER IF EXISTS trg_perdoruesit_ad;
DROP TRIGGER IF EXISTS trg_vleresimet_ai;
DROP TRIGGER IF EXISTS trg_vleresimet_au;
DROP TRIGGER IF EXISTS trg_vleresimet_ad;

DROP PROCEDURE IF EXISTS sp_kerko_mjeshtra;
DROP PROCEDURE IF EXISTS sp_numero_mjeshtra;
DROP PROCEDURE IF EXISTS sp_krijo_rezervim;
DROP PROCEDURE IF EXISTS sp_perditeso_statusin_rezervimit;
DROP PROCEDURE IF EXISTS sp_statistikat_mjeshtri;
DROP PROCEDURE IF EXISTS sp_statistikat_admin;
DROP PROCEDURE IF EXISTS hf_riparo_tabelen;

DELIMITER $$
CREATE PROCEDURE hf_riparo_tabelen(IN p_emri VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY p_emri)
     AND EXISTS (SELECT 1 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY LOWER(p_emri)) THEN
    SET @hf_sql = CONCAT('RENAME TABLE `', LOWER(p_emri), '` TO `', p_emri, '`');
    PREPARE hf_stmt FROM @hf_sql; EXECUTE hf_stmt; DEALLOCATE PREPARE hf_stmt;
  END IF;
  SET @hf_sql = CONCAT('ALTER TABLE `', p_emri, '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  PREPARE hf_stmt FROM @hf_sql; EXECUTE hf_stmt; DEALLOCATE PREPARE hf_stmt;
END$$
DELIMITER ;

CALL hf_riparo_tabelen('Rolet');
CALL hf_riparo_tabelen('Perdoruesit');
CALL hf_riparo_tabelen('Kategorite');
CALL hf_riparo_tabelen('Mjeshtrit');
CALL hf_riparo_tabelen('Sherbimet');
CALL hf_riparo_tabelen('Disponueshmeria');
CALL hf_riparo_tabelen('Rezervimet');
CALL hf_riparo_tabelen('Vleresimet');
CALL hf_riparo_tabelen('Mesazhet');
CALL hf_riparo_tabelen('TePreferuarit');
CALL hf_riparo_tabelen('Galeria');
CALL hf_riparo_tabelen('HistorikuNdryshimeve');
CALL hf_riparo_tabelen('Kontaktet');
CALL hf_riparo_tabelen('Njoftimet');
CALL hf_riparo_tabelen('RememberTokens');
DROP PROCEDURE hf_riparo_tabelen;
SET FOREIGN_KEY_CHECKS = 1;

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

-- Kontrolli: duhet të shihni 6 procedura dhe 15 triggera
SELECT (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()) AS procedura,
       (SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()) AS triggera;
