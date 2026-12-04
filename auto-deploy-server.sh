#!/bin/sh
set -eu
umask 077

base="$HOME/pet-donation-deploy"
mkdir -p "$base/releases" "$base/backups"
exec 9>"$base/deploy.lock"
flock -n 9 || exit 0

export GIT_SSH_COMMAND="ssh -i $HOME/.ssh/pet-donation-github -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes"
repository="$base/repository.git"
if [ ! -d "$repository" ]; then
    git init --bare "$repository"
    git --git-dir="$repository" remote add origin git@github.com:victorsilva29-lab/pet-donation.git
fi
git --git-dir="$repository" fetch --quiet origin production
version=$(git --git-dir="$repository" rev-parse FETCH_HEAD)
if [ -f "$base/version" ] && [ "$(cat "$base/version")" = "$version" ]; then
    exit 0
fi

previous="$HOME/pet-donation"
if [ -L "$base/current" ]; then
    previous=$(readlink -f "$base/current")
fi
release="$base/releases/$version"
mkdir -p "$release"
git --git-dir="$repository" archive "$version" | (umask 022; tar -xf - -C "$release")
cp "$previous/.env.production" "$release/.env.production"
printf '\nPET_DONATION_VERSION=%s\n' "$version" >> "$release/.env.production"

compose() {
    directory=$1
    shift
    sudo docker compose --env-file "$directory/.env.production" -f "$directory/compose.cloud.yaml" "$@"
}

# A imagem é construída enquanto a versão anterior continua atendendo.
compose "$release" config --quiet
compose "$release" build app
compose "$release" run --rm --no-deps -T app php artisan about --only=environment --no-interaction
compose "$release" run --rm --no-deps -T proxy caddy validate --config /etc/caddy/Caddyfile

backup="$base/backups/before-$version-$(date +%Y%m%d-%H%M%S).tar.gz"
compose "$previous" stop scheduler app
trap 'compose "$previous" up -d --no-build app scheduler >/dev/null 2>&1 || true' EXIT
compose "$previous" run --rm --no-deps -T app tar -C /var/www/html/storage -czf - app > "$backup"
test -s "$backup"
tar -tzf "$backup" >/dev/null
compose "$release" run --rm --no-deps -T app php artisan migrate --force --no-interaction
compose "$release" up -d --no-build --wait --wait-timeout 180
curl --fail --silent --show-error http://127.0.0.1:8088/up >/dev/null
ln -sfn "$release" "$base/current"
printf '%s\n' "$version" > "$base/version"
trap - EXIT
printf 'Publicação concluída: %s\nBackup: %s\n' "$version" "$backup"
