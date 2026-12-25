#!/usr/bin/env bash
# Richtet die App in GitHub Codespaces oder einem lokalen Dev-Container ein
set -euo pipefail

composer install --no-interaction

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate

    if [ -n "${CODESPACE_NAME:-}" ]; then
        domain="${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
        sed -i "s|^APP_URL=.*|APP_URL=https://${CODESPACE_NAME}-8000.${domain}|" .env
        # Die App sieht hinter der Weiterleitung nur http://localhost
        echo 'APP_FORCE_URL=true' >> .env
    fi
fi

php artisan migrate --force
php artisan db:seed --force
