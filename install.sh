#!/usr/bin/env bash
set -Eeuo pipefail
umask 027
cd "$(dirname "${BASH_SOURCE[0]}")"
APP=$(pwd -P)
DOMAIN=siapcpns.tcinovasi.com
[[ $# == 0 || ( $# == 1 && $1 == --check ) ]] || { echo "bash install.sh [--check]" >&2; exit 1; }
die() { printf '%s\n' "$*" >&2; exit 1; }
[[ "$APP" == "$(cd "$HOME" && pwd -P)/$DOMAIN" ]] || die "Jalankan installer dari $HOME/$DOMAIN."
[[ -f .htaccess && -f public/index.php && -f artisan ]] || die "Pastikan semua file repo termasuk .htaccess sudah tersedia."
[[ ! -L .env && ! -L public ]] || die "Periksa tautan .env atau public."
command -v curl >/dev/null || die "curl diperlukan untuk mengecek akses HTTPS."
if [[ -z "${PHP_BIN:-}" ]]; then
    for candidate in "$(command -v php || true)" /opt/cpanel/ea-php{84,83,82}/root/usr/bin/php /opt/alt/php{84,83,82}/usr/bin/php; do
        if [[ -x "$candidate" ]] && "$candidate" -r 'exit(PHP_VERSION_ID >= 80200 && extension_loaded("pdo_mysql") ? 0 : 1);'; then
            PHP_BIN=$candidate
            break
        fi
    done
fi
[[ -n "${PHP_BIN:-}" ]] || die "Pilih PHP 8.2+ dengan pdo_mysql. Atur PHP_BIN bila perlu."
"$PHP_BIN" -r 'if (PHP_VERSION_ID<80200 || !extension_loaded("pdo_mysql")) exit(1); echo "PHP ".PHP_VERSION.PHP_EOL;'
COMPOSER_BIN=${COMPOSER_BIN:-$(command -v composer || true)}
[[ -f "$COMPOSER_BIN" ]] || die "Siapkan Composer 2 atau atur COMPOSER_BIN ke lokasi composer.phar."
# Confirm the real domain serves this checkout and enforces the project root rules.
token=$("$PHP_BIN" -r 'echo bin2hex(random_bytes(16));')
probe="skd-probe-$token.txt"
trap 'rm -f -- "public/$probe"' EXIT
printf '%s' "$token" > "public/$probe"
chmod 644 "public/$probe"
fetch() { curl -sS --connect-timeout 10 --max-time 25 "$@"; }
[[ "$(fetch "https://$DOMAIN/$probe")" == "$token" ]] ||
    die "Periksa SSL, document root $APP dan dukungan RewriteRule di .htaccess."
rm -f -- "public/$probe"
trap - EXIT
for path in composer.json resources/soal/skd-check.txt; do
    [[ "$(fetch -o /dev/null -w '%{http_code}' "https://$DOMAIN/$path?$token")" == 403 ]] ||
        die "Akses $path belum diblokir dengan HTTP 403. Periksa .htaccess sebelum instalasi."
done
if [[ ${1:-} == --check ]]; then
    echo "Pemeriksaan awal berhasil. Folder domain: $APP"
    exit 0
fi
"$PHP_BIN" "$COMPOSER_BIN" install --no-dev --prefer-dist --no-interaction --optimize-autoloader
"$PHP_BIN" "$COMPOSER_BIN" check-platform-reqs --no-dev
chmod -R u+rwX storage bootstrap/cache
if [[ ! -f .env ]]; then
    read -rp "Host MySQL [localhost]: " host
    read -rp "Port MySQL [3306]: " port
    read -rp "Nama database kosong (dengan prefix cPanel): " db
    read -rp "Username database (dengan prefix cPanel): " user
    read -rsp "Password database: " pass
    echo
    printf '%s\n' "${host:-localhost}" "${port:-3306}" "$db" "$user" "$pass" | "$PHP_BIN" scripts/setup-env.php
    unset pass
fi
chmod 600 .env
artisan() { "$PHP_BIN" artisan "$@"; }
artisan config:clear
"$PHP_BIN" scripts/check-host.php
artisan migrate --force
if ! "$PHP_BIN" scripts/check-host.php admin; then
    artisan skd:admin
fi
artisan config:cache
artisan view:cache
artisan route:cache
echo "Instalasi selesai. Buka https://$DOMAIN/login"
