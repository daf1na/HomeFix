#!/usr/bin/env bash
set -euo pipefail

# HOMEFIX - Nisja e shpejtë e mjedisit PHP 8 + MySQL/MariaDB (Linux/macOS/sandbox)
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

PHP_HOST="${PHP_HOST:-127.0.0.1}"
PHP_PORT="${PHP_PORT:-8080}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_NAME="${DB_NAME:-homefix_db}"
DB_USER="${DB_USER:-homefix}"
DB_PASS="${DB_PASS:-homefix}"

mkdir -p public/uploads/profiles public/uploads/portfolio storage/bookings storage/reports logs

# 1. Instalo PHP 8 + MariaDB nëse mungojnë (vetëm kur sudo pa fjalëkalim është i disponueshëm)
if ! command -v php >/dev/null 2>&1 || ! php -m 2>/dev/null | grep -qi '^pdo_mysql$' || ( ! command -v mariadbd >/dev/null 2>&1 && ! command -v mysqld >/dev/null 2>&1 ); then
  if command -v sudo >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    echo "[HOMEFIX] Duke instaluar PHP 8 dhe MariaDB..."
    sudo -n apt-get update -qq
    sudo -n DEBIAN_FRONTEND=noninteractive apt-get install -y -qq \
      php-cli php-mysql php-mbstring php-gd php-curl php-xml php-zip mariadb-server
  else
    echo "[HOMEFIX] Mungon PHP (me pdo_mysql) ose MySQL/MariaDB." >&2
    exit 1
  fi
fi

# 2. Nis shërbimin MariaDB / MySQL nëse nuk është aktiv
if ! mysqladmin ping -h "$DB_HOST" -P "$DB_PORT" --silent 2>/dev/null; then
  if command -v sudo >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    sudo -n service mariadb start 2>/dev/null || sudo -n service mysql start 2>/dev/null || true
    for _ in $(seq 1 20); do
      if sudo -n mariadb -e "SELECT 1" >/dev/null 2>&1 || mysqladmin ping -h "$DB_HOST" -P "$DB_PORT" --silent 2>/dev/null; then
        break
      fi
      sleep 0.5
    done
  fi
fi

# 3. Siguro përdoruesin dhe importo homefix_db.sql nëse baza nuk ekziston ende
if ! mysql -h "$DB_HOST" -P "$DB_PORT" -u"$DB_USER" -p"$DB_PASS" -e "SELECT 1" >/dev/null 2>&1; then
  if command -v sudo >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    sudo -n mariadb -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}'; CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}'; GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost'; GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1'; GRANT SUPER ON *.* TO '${DB_USER}'@'localhost'; GRANT SUPER ON *.* TO '${DB_USER}'@'127.0.0.1'; FLUSH PRIVILEGES;"
  fi
fi

if ! mysql -h "$DB_HOST" -P "$DB_PORT" -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" -e "SELECT 1 FROM Perdoruesit LIMIT 1" >/dev/null 2>&1; then
  echo "[HOMEFIX] Duke importuar database/homefix_db.sql..."
  mysql -h "$DB_HOST" -P "$DB_PORT" -u"$DB_USER" -p"$DB_PASS" --default-character-set=utf8mb4 < "$ROOT_DIR/database/homefix_db.sql"
fi

# 4. Gjenero çelësin lokal të enkriptimit nëse nuk ekziston (pa e shkruar në kod)
if [ -z "${APP_KEY:-}" ] && [ ! -s "$ROOT_DIR/storage/.app_key" ]; then
  php -r "file_put_contents('$ROOT_DIR/storage/.app_key', bin2hex(random_bytes(32)), LOCK_EX);"
  chmod 600 "$ROOT_DIR/storage/.app_key" 2>/dev/null || true
fi

if [ "${1:-}" = "--setup-only" ]; then
  echo "[HOMEFIX] Mjedisi PHP + MySQL është gati."
  exit 0
fi

echo "[HOMEFIX] Duke nisur serverin PHP në http://${PHP_HOST}:${PHP_PORT}"
export DB_HOST DB_PORT DB_NAME DB_USER DB_PASS
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php -d upload_max_filesize=4M -d post_max_size=8M -d display_errors=0 -S "${PHP_HOST}:${PHP_PORT}" -t "$ROOT_DIR/public" "$ROOT_DIR/router.php"
