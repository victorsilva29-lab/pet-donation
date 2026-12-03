#!/bin/sh
set -eu
cd "$(dirname "$0")"
umask 077
mkdir -p backups
backup="backups/pet-donation-$(date +%Y%m%d-%H%M%S).tar.gz"
docker compose stop scheduler app
trap 'docker compose start app scheduler >/dev/null 2>&1 || true' EXIT
docker compose run --rm --no-deps -T app tar -C /var/www/html/storage -czf - app > "$backup"
if [ ! -s "$backup" ]; then
    echo 'O backup ficou vazio. Não prossiga com a atualização.' >&2
    exit 1
fi
tar -tzf "$backup" >/dev/null
echo "Backup dos dados: $backup"
echo 'Guarde também uma cópia protegida do .env.production fora deste servidor.'
