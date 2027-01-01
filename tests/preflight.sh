#!/usr/bin/env bash
# Exercise the PHP front controller without vendor, a database or an .env.
set -eu
cd "$(dirname "$0")/.."
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
mkdir "$tmp/public"
cp public/index.php "$tmp/public/"
check_status() {
    actual=$(php -r '
        $_SERVER["REQUEST_URI"] = $argv[1];
        register_shutdown_function(function () { echo http_response_code(); });
        require $argv[2];
    ' "$1" "$tmp/public/index.php")
    [[ "$actual" == *"$2" ]] || { echo "Unexpected response for $1: $actual"; exit 1; }
    echo "OK $1 ($2)"
}
check_status '/composer.json?skd=123' 404
check_status '/resources/soal/skd-check-123.txt?skd=123' 404
check_status '/login' 503
