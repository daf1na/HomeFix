# Deploy HOMEFIX to Silly Development

HOMEFIX is a PHP and MySQL application. Create it as a **website**, not as a Node.js server. Silly Development's website service runs PHP 8.3, 8.4 or 8.5 and serves the `public` folder by default. This repository is arranged so that `public/` contains the visitor-facing PHP pages, API endpoints, CSS, JavaScript, images and uploaded images. PHP code, configuration, SQL and runtime data stay outside the served folder.

## Set up the website

1. In Silly Development, create a blank PHP website and choose PHP 8.4.
2. Deploy the repository's **top-level folder** (the folder containing this file) by Git or SFTP. Keep the website setting **Folder visitors see** set to `public`.
3. Create a MariaDB database and database user in the Silly Development panel. For an **empty** database, import `database/homefix_silly.sql`. If the database already has data, back it up and run `database/riparo_silly.sql`; it keeps all rows and restores the stored procedures (search filters), triggers, collation and table names. Do not use `homefix_db.sql` on the host: it drops and recreates a database named `homefix_db`, which is for XAMPP only.
4. Keep one private `.env` file at the repository top level. It contains both the local and Silly database profiles. Leave `APP_ENV=auto`: requests from `localhost`, `127.0.0.1` and local `.test` / `.local` / `.localhost` domains select `DB_LOCAL_*`; other website hostnames select `DB_SILLY_*`. You can override `APP_ENV` with a PHP environment variable if you use a different local hostname. Silly values can also be supplied as `DB_SILLY_*` environment variables, which take precedence over the file:

   ```ini
   APP_ENV=auto
   APP_DEBUG=false
   APP_TIMEZONE=Europe/Belgrade
   APP_KEY=<64-character-hex-secret>
   COOKIE_SAMESITE=Lax
   DB_SILLY_HOST=<database-host-from-panel>
   DB_SILLY_PORT=3306
   DB_SILLY_NAME=<database-name-from-panel>
   DB_SILLY_USER=<database-user-from-panel>
   DB_SILLY_PASSWORD=<database-password-from-panel>
   ```

   Generate a fresh key with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. `.env` is Git-ignored so credentials stay out of the repository. Upload that same file separately to the website's top folder using its Files tab or SFTP; Git deploys do not include it. `.env.example` documents the options without production credentials.

5. In website settings, add `uploads/` under **Folders without PHP**. Uploads are intentionally visitor-readable images, but PHP must not run there. The `.htaccess` in `public/` helps on Apache hosts; Silly Development uses Caddy and does not read `.htaccess`, so set this in the panel.
6. Enable **Always use HTTPS** in the website settings.
7. Open the website and check the home page, sign-in, registration, image loading, and the database-backed pages. Then create a test account and confirm an uploaded image is saved under `public/uploads/`.

## Edit only the pages in `public/`

Pages exist once, in `public/`. Silly serves only that folder, so a `kerko.php` placed at the top level never reaches the live site. On XAMPP, open `http://localhost/HomeFix/` (it redirects to `public/`).

## Project layout

- `public/`: document root; this is the only folder visitors can request.
- `config/`, `core/`, `models/`, `includes/`, `lang/`: PHP internals outside the document root, still readable by the application.
- `database/`: schema and seed data; never publicly served.
- `.env`: the single local and production settings file; keep at the top level and out of Git.
- `storage/` and `logs/`: private runtime files outside the document root.
- `public/uploads/`: user-uploaded images. The application validates images and stores them here; prevent PHP execution with the hosting setting above.

The application does not need `npm install`, a Node process, or Composer packages to serve its PHP pages. Build/deploy tools do not run automatically on Silly Development; deploy the files already present in the repository. For local PHP's built-in server, `composer serve` now serves `public/` while the router and private code remain at the top level.

## Hosting notes

- Silly Development's `.htaccess` handling is not active. Its routing and upload execution settings are configured in the website panel. HOMEFIX links directly to `.php` pages, so it does not depend on Apache's clean-URL rewrite rule.
- PHP can read the private folders beside `public/`; visitors cannot request those files through the website.
- Email delivery is not configured by this folder layout. If the application needs outbound email on the host, configure a supported SMTP provider rather than assuming PHP `mail()` is available.
