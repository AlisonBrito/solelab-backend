#!/bin/sh
# Roda toda vez que o servidor liga (ou acorda).
set -e

# O Render informa o endereço público da API nesta variável
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Cria no banco só as tabelas e colunas que ainda não existem
php artisan migrate --force

# Agendador (cancela pedidos vencidos), em segundo plano; se cair, volta sozinho
(while true; do php artisan schedule:work --quiet || true; sleep 5; done) &

exec apache2-foreground
