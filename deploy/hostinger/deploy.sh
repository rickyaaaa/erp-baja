#!/usr/bin/env bash
set -euo pipefail
umask 077

state="$HOME/apps/erp-baja"
deployment="$HOME/apps/erp-baja-deploy"
site="$HOME/domains/erp.ricksitestudio.com/public_html"
url=https://erp.ricksitestudio.com
php=/opt/alt/php83/usr/bin/php
export PATH="/opt/alt/alt-nodejs22/root/usr/bin:$PATH"
database="$state/database/database.sqlite"
environment="$state/.env"
approved_ref=refs/heads/deploy/production

exec 9>"$deployment/deploy.lock"
flock -n 9 || exit 0

[[ -f $site/index.php && -d $site/build/assets && -L $deployment/current ]]
[[ -f $database && -f $environment ]]
[[ $(stat -c '%a' "$environment") == 600 && $(stat -c '%a' "$database") == 600 ]]
[[ $(git -C "$state" remote get-url origin) == https://github.com/rickyaaaa/erp-baja.git ]]

remote=$(git -C "$state" ls-remote origin "$approved_ref")
[[ -n $remote ]] || exit 0
revision=${remote%%$'\t'*}
[[ $revision =~ ^[a-f0-9]{40}$ ]]
previous=$(readlink "$deployment/current")
active=$(git -C "$state" rev-parse HEAD)
if [[ -f $previous/.revision ]]; then
    active=$(<"$previous/.revision")
fi
if [[ $active == "$revision" ]]; then
    exit 0
fi

attempt_file="$deployment/last-attempt"
if [[ -f $attempt_file && $(<"$attempt_file") == "$revision" ]] \
    && (( $(date +%s) - $(stat -c %Y "$attempt_file") < 300 )); then
    exit 0
fi

exec >> "$deployment/deploy.log" 2>&1
git -C "$state" fetch --no-tags origin "$approved_ref"
revision=$(git -C "$state" rev-parse FETCH_HEAD)
if ! git -C "$state" merge-base --is-ancestor "$active" "$revision"; then
    echo 'The verified commit is not a forward update from the active release.' >&2
    exit 1
fi
printf '\n%s Deploying %s\n' "$(date -u +%FT%TZ)" "$revision"
printf '%s\n' "$revision" > "$attempt_file"
release=$(mktemp -d "$deployment/releases/$revision.XXXXXX")
switched=false

activate() {
    ln -sfn -- "$1" "$deployment/next"
    mv -Tf -- "$deployment/next" "$deployment/current"
}

cleanup() {
    status=$?
    if (( status != 0 )); then
        if [[ $switched == true ]]; then
            activate "$previous"
            echo 'Restored the previous release.' >&2
        fi
        if [[ $(readlink "$deployment/current") != "$release" ]]; then
            rm -rf -- "$release"
        fi
    fi
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

git -C "$state" archive "$revision" | tar -xf - -C "$release"
cd "$release"
[[ ! -e .env && ! -e database/database.sqlite ]]

# Use Composer and npm lockfiles. No application secrets are linked during the build.
"$php" /usr/local/bin/composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader
"$php" /usr/local/bin/composer check-platform-reqs --no-dev
npm ci --no-audit --no-fund
npm run build
rm -rf -- "$release/node_modules"

ln -s -- "$environment" .env
ln -s -- "$database" database/database.sqlite
mv -- storage storage-template
ln -s -- "$state/storage" storage
mkdir -p bootstrap/cache/views

export DB_DATABASE="$database"
export VIEW_COMPILED_PATH="$release/bootstrap/cache/views"
"$php" artisan package:discover --quiet
migrations=$("$php" artisan migrate:status --no-ansi --no-interaction)
if [[ $migrations == *Pending* ]]; then
    echo 'Pending database migrations require a separate, reviewed rollout.' >&2
    exit 1
fi
"$php" artisan optimize --no-interaction

backup=$(mktemp "$deployment/backups/$(date -u +%Y%m%dT%H%M%S)-${revision:0:12}.XXXXXX")
if ! sqlite3 -batch -bail -readonly "$database" '.timeout 10000' ".backup '$backup'" \
    || [[ $(sqlite3 -batch -bail -readonly "$backup" 'PRAGMA quick_check;') != ok ]]; then
    rm -f -- "$backup"
    echo 'The SQLite backup did not pass verification.' >&2
    exit 1
fi
echo 'Private SQLite backup verified.'

# Keep prior hashed assets available to clients with a page already open.
rsync -rpt --chmod=D755,F644 --ignore-existing public/build/assets/ "$site/build/assets/"
printf '%s\n' "$revision" > .revision

switched=true
activate "$release"
healthy=false
for attempt in 1 2 3 4; do
    if curl -fsS --max-time 12 -D - -o /dev/null "$url/up?release=$revision" \
        | tr -d '\r' | grep -Fix "x-erp-release: $revision" >/dev/null \
        && curl -fsS --max-time 12 -o /dev/null "$url/"; then
        healthy=true
        break
    fi
    sleep 3
done
if [[ $healthy != true ]]; then
    echo 'The deployed revision failed the live health check.' >&2
    exit 1
fi

rsync -rpt --chmod=D755,F644 --exclude=/index.php --exclude=/build/ --exclude='.*' public/ "$site/"
echo "Live on $url: $revision"

# Keep the current and previous releases, including after a long gap between pushes.
find "$deployment/releases" -mindepth 1 -maxdepth 1 -type d -mtime +14 \
    ! -path "$release" ! -path "$previous" -exec rm -rf -- {} + \
    || echo 'Unable to remove some old release files.' >&2
