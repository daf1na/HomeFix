# HOMEFIX – Platforma e shërbimeve shtëpiake (PHP 8 + MySQL)

**HOMEFIX** është një aplikacion i plotë ueb (marketplace) për shërbimet e shtëpisë që lidh klientët me mjeshtra të kualifikuar dhe të verifikuar për riparime, instalime, mirëmbajtje dhe renovime.

> *“Çdo riparim fillon me mjeshtrin e duhur.”*

Ndërtuar me **PHP 8+ (i pastër, pa framework)**, **MySQL / MariaDB**, **PDO**, **HTML5**, **CSS3**, **JavaScript (AJAX / Fetch API)**, **Bootstrap 5** dhe **Chart.js**. Ndërfaqja është në gjuhën **shqipe**, me përkthim në **anglisht** (`lang/`).

---

## 1. Kërkesat

| Komponenti | Versioni |
|---|---|
| PHP | 8.1+ (testuar me PHP 8.2) me `pdo_mysql`, `fileinfo`, `openssl`, `mbstring`, `json`, `session`, `filter`, `gd` |
| MySQL / MariaDB | MySQL 8.0+ ose MariaDB 10.4+ (testuar me MariaDB 10.11) |
| Server ueb | Apache 2.4+ me `mod_rewrite` (XAMPP) ose serveri i integruar i PHP-së (`php -S`) |
| Internet | Për Bootstrap 5, Bootstrap Icons, Chart.js dhe fontin Manrope (CDN) |

## 2. Instalimi në XAMPP (Windows / macOS / Linux)

1. Kopjoni dosjen e projektit në `htdocs/homefix` (p.sh. `C:\xampp\htdocs\homefix`).
   *(Shënim: dosjet `src/`, `node_modules/`, `.next/` dhe skedarët `package*.json` / `next.config.ts` / `tsconfig.json` shërbejnë vetëm si urë preview për këtë mjedis sandbox dhe mund të hiqen kur e kopjoni në XAMPP.)*
2. Nisni **Apache** dhe **MySQL** nga XAMPP Control Panel.
3. Importoni `database/homefix_db.sql` (seksioni 3).
4. Kopjoni `.env.example` në `.env` dhe plotësoni vlerat (seksioni 4).
5. Hapni në shfletues: **http://localhost/homefix/public/** (ose caktoni Apache DocumentRoot direkt te `htdocs/homefix/public`).

### Nisja e shpejtë me serverin e integruar të PHP-së (pa Apache)

```bash
php -S 127.0.0.1:8080 -t public router.php
```
ose me skriptin automatik (Linux):
```bash
bash scripts/start-php.sh
```

## 3. Importimi i bazës së të dhënave (`homefix_db`)

Skedari `database/homefix_db.sql` krijon bazën `homefix_db`, 15 tabelat, çelësat primarë/të huaj, indekset, kufizimet unike, 6 procedurat e ruajtura, 15 triggerët dhe të dhënat demonstrative në shqip.

**Me terminal (CMD / bash):**
```bash
mysql -u root -p --default-character-set=utf8mb4 < database/homefix_db.sql
```

**Me phpMyAdmin:** *Import* → zgjidhni `database/homefix_db.sql` → *Character set*: `utf8mb4` → *Import / Go*.

- **15 tabela:** `Rolet`, `Perdoruesit`, `Mjeshtrit`, `Kategorite`, `Sherbimet`, `Disponueshmeria`, `Rezervimet`, `Vleresimet`, `Mesazhet`, `TePreferuarit`, `Galeria`, `HistorikuNdryshimeve`, `Kontaktet`, `Njoftimet`, `RememberTokens`.
- **6 procedura të ruajtura:** `sp_kerko_mjeshtra`, `sp_numero_mjeshtra`, `sp_krijo_rezervim`, `sp_perditeso_statusin_rezervimit`, `sp_statistikat_mjeshtri`, `sp_statistikat_admin`.
- **15 triggerë:** 12 triggerë auditimi (`INSERT`, `UPDATE`, `DELETE` për `Rezervimet`, `Mjeshtrit`, `Sherbimet`, `Perdoruesit`) + 3 triggerë për rillogaritjen automatike të vlerësimit mesatar në `Vleresimet`.

## 4. Konfigurimi i mjedisit (`.env`)

Kopjoni `.env.example` në `.env` (lexohet nga `config/config.php` me `fopen()`/`fgets()`/`fclose()`). Variablat e mjedisit (`getenv`) kanë përparësi ndaj `.env`.

```ini
APP_ENV=auto
APP_DEBUG=false
APP_TIMEZONE=Europe/Belgrade
APP_KEY=
SESSION_TIMEOUT=1800
COOKIE_SAMESITE=Lax
DB_LOCAL_HOST=127.0.0.1
DB_LOCAL_PORT=3306
DB_LOCAL_NAME=homefix_db
DB_LOCAL_USER=root
DB_LOCAL_PASSWORD=
DB_SILLY_HOST=
DB_SILLY_PORT=3306
DB_SILLY_NAME=
DB_SILLY_USER=
DB_SILLY_PASSWORD=
```

Gjeneroni një `APP_KEY` të sigurt (64 karaktere hex):
```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```
*(Në mjedis `local`, nëse `APP_KEY` lihet bosh, aplikacioni gjeneron automatikisht një çelës të rastësishëm në `storage/.app_key` me `file_put_contents()`. Në `production`, `APP_KEY` kërkohet detyrimisht nga mjedisi.)*

## 5. Adresat lokale (XAMPP)

Kur DocumentRoot mbetet `htdocs`, URL-të nisin me `http://localhost/homefix/public/`. Nëse DocumentRoot caktohet te `htdocs/homefix/public`, hiqni segmentin `/homefix/public` nga adresat.

| Faqja | URL |
|---|---|
| Ballina | `http://localhost/homefix/public/` |
| Shërbimet | `http://localhost/homefix/public/sherbimet.php` |
| Gjej mjeshtër (kërkimi AJAX) | `http://localhost/homefix/public/kerko.php` |
| SmartMatch | `http://localhost/homefix/public/smartmatch.php` |
| Rreth nesh | `http://localhost/homefix/public/rreth-nesh.php` |
| Kontakti | `http://localhost/homefix/public/kontakti.php` |
| Kyçu / Regjistrohu | `http://localhost/homefix/public/kycu.php` · `regjistrohu.php` |
| Paneli i klientit | `http://localhost/homefix/public/klient/index.php` |
| Paneli i mjeshtrit | `http://localhost/homefix/public/mjeshter/index.php` |
| Paneli i administratorit (Dashboard) | `http://localhost/homefix/public/admin/index.php` (pas kyçjes si administrator shfaqet lidhja “Paneli” në menunë kryesore) |
| Admin · Mjeshtrit, Klientët, Përdoruesit | `admin/mjeshtrit.php` · `admin/klientet.php` · `admin/perdoruesit.php` |
| Admin · Kategoritë & Shërbimet, Rezervimet & Vlerësimet | `admin/katalogu.php` · `admin/rezervimet.php` |
| Admin · Historiku, Raportet, Logjet | `admin/historiku.php` · `admin/raportet.php` · `admin/logjet.php` |
| Admin · Cilësimet e platformës | `admin/konfigurimi.php` (kontakti publik, rrjetet sociale, gjendja e sistemit, mirëmbajtja) |

## 6. Llogaritë demonstrative

| Roli | Email | Fjalëkalimi |
|---|---|---|
| Administrator | `admin@homefix.al` | `Admin123!` |
| Mjeshtër (elektricist) | `besnik@homefix.al` | `Mjeshter123!` |
| Mjeshtër (hidraulik) | `lirim@homefix.al` | `Mjeshter123!` |
| Mjeshtër (piktor) | `erald@homefix.al` | `Mjeshter123!` |
| Klient | `liridona@homefix.al` | `Klient123!` |
| Klient | `ardit.klient@homefix.al` | `Klient123!` |

Mjeshtri `Ilir Dervishi` (`ilir@homefix.al`) është në statusin **në pritje** për të testuar aprovimin nga administratori.

## 7. Struktura e projektit PHP

```text
/
├── public/                    # Document root (faqe, API, assets, uploads)
│   ├── index.php, sherbimet.php, kerko.php, mjeshtri.php, rezervo.php, smartmatch.php
│   ├── rreth-nesh.php, kontakti.php, kycu.php, regjistrohu.php, dil.php
│   ├── admin/, api/, klient/, mjeshter/
│   ├── assets/                 # css/app.css, js/app.js, images/
│   └── uploads/                # profiles/, portfolio/ (PHP execution disabled)
├── index.php                  # Ridrejton te public/ (vetëm për XAMPP)
├── router.php                 # Router i sigurt për php -S
├── .env.example               # Shembull konfigurimi pa sekrete
├── DEPLOY-SILLY-DEVELOPMENT.md # Udhëzuesi i hostimit
├── composer.json              # Kërkesat e PHP 8.1+ dhe ekstensioneve
├── config/
│   ├── config.php             # Konfigurimi qendror (.env + getenv)
│   └── bootstrap.php          # Inicializimi (require_once, include_once, sesioni, CSRF, gabimet)
├── core/                      # Database (PDO), Security, Auth, Helpers, Logger, Upload, Menu, Settings, Language
├── models/                    # Craftsmen, Bookings, Social, Admin, SmartMatch
├── includes/                  # header.php, footer.php, partials.php
├── lang/                      # en.php (ndërfaqja), en-content.php (të dhënat e DB-së)
├── database/
│   ├── homefix_db.sql         # XAMPP: krijon bazën, procedurat, triggerët, të dhënat demo
│   ├── homefix_silly.sql      # Hosting: e njëjta skemë për një databazë bosh
│   └── riparo_silly.sql       # Hosting: riparon një databazë ekzistuese pa fshirë të dhëna
├── storage/                   # bookings/ (konfirmime .txt/.json), reports/ (CSV, PDF), settings.json
├── logs/                      # app.log (regjistri i sigurt i ngjarjeve)
├── scripts/start-php.sh       # Skript nisjeje për PHP 8 + MariaDB
└── src/, *.ts, package*.json  # Vetëm urë preview; nuk i duhen aplikacionit PHP
```

## 8. Mbulimi i temave të avancuara PHP & MySQL

| Tema | Ku është implementuar |
|---|---|
| `include`, `require`, `include_once`, `require_once` | `config/bootstrap.php` (`require_once`, `include_once`), `core/Helpers.php` (`require`), faqet (`include` për `header.php`/`footer.php`) |
| `fopen()`, `fread()`, `fgets()`, `fclose()` | `config/config.php` (`.env`), `core/Logger.php::read()` (`fgets`), `core/Upload.php::streamDownload()` (`fread`) |
| Shikuesi i logjeve (Admin) | `admin/logjet.php` (filtrim sipas nivelit, kërkim, pastrim, numri i gabimeve) |
| `fopen()`, `fwrite()`, `file_put_contents()` | `core/Upload.php::writeTextFile()`, `core/Logger.php::write()`, `models/Bookings.php` (konfirmime `.txt` & `.json`), `core/Security.php` (`.app_key`), `models/Admin.php::exportBookingsCsv()` |
| Ngarkimi i skedarëve (Upload) | `core/Upload.php::image()` – validim i gabimit, emrit, madhësisë (2 MB), shtesës, MIME (`finfo`) dhe `getimagesize()` |
| Array shumëdimensionale & Data/Ora | `core/Menu.php`, `models/SmartMatch.php`, `models/Bookings.php::slotsFor()`, `mjeshter/kalendari.php`, `core/Helpers.php` (`date`, `time`, `strtotime`, `DateTimeImmutable`) |
| Procedura të ruajtura (PDO) | `core/Database.php` (`call`, `callMulti` me `nextRowset()`, `callWithOut` me `OUT`), `database/homefix_db.sql` |
| Triggerët & `HistorikuNdryshimeve` | `database/homefix_db.sql` (15 triggerë, `@homefix_user_id`), `admin/historiku.php` |
| Cookies & Enkriptimi | `core/Security.php` (`openssl_encrypt` / `openssl_decrypt` AES-256-GCM për `hf_pref`), `core/Auth.php` (`hf_remember` me selector/validator hash + rrotullim) |
| Sesionet & SQL Injection | `session_start`, `session_regenerate_id`, `session_destroy`, timeout, PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), CSRF (`hash_equals`), `e()` (`htmlspecialchars`) |
| Filtrat e avancuar | `filter_var()`, `filter_input()`, `filter_input_array()` në `core/Helpers.php` dhe `includes/partials.php`; kërkim i kombinuar, renditje, paginim dhe AJAX |
| Error & Exception Handling | `try/catch/finally/throw`, `AppException`, `PDOException`, `set_exception_handler`, `set_error_handler`, mesazhe në shqip dhe logim me maskim sekretesh |
| Menu dinamike & Rolet | `core/Menu.php` (dropdown nga DB, sidebar sipas rolit, gjendje aktive, offcanvas mobile), `core/Auth.php` (`requireRole`, `can`) |
| SmartMatch | `models/SmartMatch.php` – sistem real me rregulla dhe pesha në shqip, i gatshëm për AI përmes `SmartMatch::setAnalyzer()` |

## 9. Udhëzime testimi

1. **Sintaksa PHP:** `composer lint` (ose `php -l` për çdo skedar).
2. **Regjistrimi & Kyçja:** regjistroni një klient dhe një mjeshtër me foto te `regjistrohu.php`; testoni bllokimin pas 5 përpjekjesh të gabuara te `kycu.php` dhe opsionin “Më mbaj të kyçur”.
3. **Lejet & CSRF:** si klient hapni `admin/index.php` (403); dërgoni POST pa `_csrf` (419).
4. **Kërkimi & Cookies:** testoni filtrat e kombinuara, renditjen, faqen 2 dhe “Pastro” te `kerko.php`; rihapni `kerko.php` për të parë cookie-n e enkriptuar `hf_pref`.
5. **Rezervimi & Konfirmimi:** krijoni një rezervim te `rezervo.php`, provoni të njëjtin orar (bllokohet), shkarkoni konfirmimin `.txt` nga `klient/rezervimet.php`.
6. **Statusi & Vlerësimi:** si mjeshtër pranoni → filloni → përfundoni punën; si klient lini vlerësim dhe verifikoni rillogaritjen automatike të mesatares (trigger).
7. **Mesazhet & Njoftimet:** dërgoni mesazhe te `mesazhet.php` (AJAX + polling 4s) dhe kontrolloni zilen e njoftimeve.
8. **SmartMatch:** provoni *“Më duhet një hidraulik në Prishtinë për rrjedhjen e ujit në banjë.”* te `smartmatch.php`.
9. **Admin:** aprovoni `Ilir Dervishi`, kryeni CRUD te përdoruesit/kategoritë/shërbimet/rezervimet, kontrolloni `admin/historiku.php`, eksportoni CSV te `admin/raportet.php` dhe shikoni `admin/logjet.php`.

## 10. Hostimi, HTTPS dhe siguria në prodhim

1. Ngarkoni skedarët PHP në hosting (cPanel/VPS) dhe drejtoni domain-in te dosja `public/` (pjesa tjetër e projektit mbetet jashtë dosjes publike).
2. Krijoni një përdorues MySQL të dedikuar me privilegje minimale vetëm për `homefix_db` (mos përdorni `root`).
3. Vendosni `APP_ENV=production`, `APP_DEBUG=false`, `COOKIE_SAMESITE=Lax` (ose `Strict`) dhe një `APP_KEY` unik si variabla mjedisi (ose `.env` jashtë `public_html`).
4. Aktivizoni **HTTPS** (Let's Encrypt), çkomentoni ridrejtimin HTTP → HTTPS në `.htaccess` dhe aktivizoni HSTS (`Strict-Transport-Security`). Cookie-t marrin automatikisht flag-un `Secure` mbi HTTPS.
5. Jepni leje shkrimi vetëm për `public/uploads/`, `storage/` dhe `logs/` (pa listim dosjesh; `uploads/.htaccess` bllokon ekzekutimin e PHP-së).
6. Ndryshoni ose fshini llogaritë demonstrative dhe bëni backup të rregullt (`mysqldump homefix_db > backup.sql`).
