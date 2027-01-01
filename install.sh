#!/usr/bin/env bash
set -Eeuo pipefail
umask 027
cd "$(dirname "${BASH_SOURCE[0]}")"
APP=$(pwd -P)
DOMAIN=siapcpns.tcinovasi.com
WEB="$HOME/$DOMAIN"
die() { printf '%s\n' "$*" >&2; exit 1; }
[[ "$APP" == "$HOME/siapcpns-app" ]] || die "Simpan repo di $HOME/siapcpns-app, di luar folder publik."
[[ ! -L "$WEB" ]] || die "Periksa folder domain. Tujuan berupa tautan simbolik."
if [[ ! -d "$WEB" ]]; then mkdir -m 755 "$WEB"; fi
assets=(.htaccess exam.js gedung.svg robots.txt style.css favicon.ico index.php)
for file in "${assets[@]}"; do
    [[ ! -L "$WEB/$file" ]] || die "Periksa tautan $WEB/$file."
    if [[ -e "$WEB/$file" && ! -f .hosting-installed ]]; then
        die "File $WEB/$file sudah ada. Cadangkan dan pindahkan file yang bentrok sebelum instalasi awal."
    fi
done
[[ ! -e "$WEB/.env" && ! -e "$WEB/artisan" && ! -e "$WEB/.git" ]] || die "Pindahkan kode privat dari folder publik lebih dahulu."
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
# Keep all private code outside the document root. Publish the entry point last.
touch .hosting-installed
for file in "${assets[@]}"; do
    tmp=$(mktemp "$WEB/.deploy.XXXXXXXX")
    if [[ "$file" == index.php ]]; then
        echo "<?php require dirname(__DIR__).'/siapcpns-app/public/index.php';" > "$tmp"
    else
        cp "public/$file" "$tmp"
    fi
    chmod 644 "$tmp"
    mv -f "$tmp" "$WEB/$file"
done
echo "Instalasi selesai. Buka https://$DOMAIN/login"
