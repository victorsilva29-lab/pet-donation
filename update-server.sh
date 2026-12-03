#!/bin/sh
set -eu
cd "$(dirname "$0")"
docker compose build app
sh ./backup-server.sh
docker compose stop scheduler app
echo 'Aplicando as migrações. Em caso de falha, os serviços permanecerão parados para análise.'
docker compose run --rm --no-deps -T app php artisan migrate --force --no-interaction
docker compose up -d --wait --wait-timeout 120
echo 'Atualização concluída. Confira o site e o envio de e-mails.'
