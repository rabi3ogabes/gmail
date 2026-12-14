#!/usr/bin/env bash
#
# MailHub deploy script — pull, build, migrate, cache, restart workers.
# Run from the project root on the server:  bash deploy/deploy.sh
#
# Assumes: git checkout, PHP 8.3+, Composer, Node, and Supervisor configured
# (see deploy/supervisor/mailhub-worker.conf and DEPLOYMENT.md).

set -euo pipefail

echo "==> Enabling maintenance mode"
php artisan down --render="errors::503" --retry=15 || true
trap 'php artisan up || true' EXIT

echo "==> Pulling latest code"
git pull --ff-only

echo "==> Installing PHP dependencies (production)"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "==> Building front-end assets"
npm ci
npm run build

echo "==> Running migrations"
php artisan migrate --force

echo "==> Rebuilding caches"
php artisan optimize:clear
php artisan optimize          # config + route + view + events
php artisan storage:link || true

echo "==> Restarting queue workers"
php artisan queue:restart

echo "==> Deploy complete"
# `php artisan up` runs via the EXIT trap.
