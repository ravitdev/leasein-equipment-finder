#!/usr/bin/env bash
set -euo pipefail

fail() {
    echo "Error: $*" >&2
    exit 1
}

compose() {
    docker compose -f compose.yaml "$@" >/dev/null 2>&1 || fail "$hint"
}

cd "$(dirname "$0")/.."
echo '[1/8] Verificando Docker y Compose...'
command -v docker >/dev/null || fail 'Instala Docker con Compose.'
docker info >/dev/null 2>&1 || fail 'Inicia Docker Desktop o Docker Engine.'
help_text=$(docker compose up --help 2>/dev/null) || fail 'Instala Docker Compose.'
[[ $help_text == *--wait-timeout* ]] || fail 'Actualiza Docker Compose para usar --wait y --wait-timeout.'

echo '[2/8] Preparando el entorno local...'
for file in compose.yaml Dockerfile .env.example artisan bootstrap/app.php composer.json composer.lock package.json package-lock.json vite.config.js resources/js/app.js scripts/local.php; do
    [[ -f $file ]] || fail "Falta $file. Revisa la copia del repositorio."
done
if [[ ! -e .env ]]; then
    (umask 077; set -C; cat .env.example > .env) || fail 'Revisa los permisos para crear .env.'
fi
hint='Comprueba .env y compose.yaml con docker compose config --quiet.'
compose config --quiet

echo '[3/8] Construyendo la imagen PHP...'
hint='Revisa la red y el espacio de Docker. Prueba docker compose build app.'
compose build app

echo '[4/8] Instalando dependencias y preparando Laravel...'
hint='Revisa la red, composer.lock y los permisos de storage y bootstrap/cache.'
compose run --rm --no-deps -T app composer install --no-interaction --no-progress
hint='Revisa .env y sus permisos. Se requiere APP_ENV=local, pgsql en db:5432, DB_DATABASE=leasein, sin DB_URL ni caché de Laravel.'
compose run --rm --no-deps -T app php scripts/local.php prepare
hint='Revisa la red y package-lock.json. Prueba docker compose run --rm node npm ci.'
compose run --rm --no-deps -T node sh -ec 'test -x node_modules/.bin/vite && cmp -s package-lock.json node_modules/.setup-lock || { npm ci && cp package-lock.json node_modules/.setup-lock; }'

echo '[5/8] Esperando a PostgreSQL...'
hint='PostgreSQL no responde. Revisa docker compose logs db y las variables locales.'
compose up -d --wait --wait-timeout 90 db

echo '[6/8] Aplicando migraciones y comprobando el inventario...'
hint='Revisa la base local leasein, las credenciales de .env y el estado de las migraciones.'
compose run --rm --no-deps -T app php scripts/local.php database

echo '[7/8] Iniciando Laravel y Vite...'
hint='Comprueba los puertos 8000 y 5173 y revisa docker compose ps.'
compose up -d --wait --wait-timeout 90

echo '[8/8] Verificando la web, la API, /up y Vite...'
hint='Fallo en la web, API, /up o Vite. Revisa docker compose logs app node.'
compose exec -T app php scripts/local.php check

echo 'Instalación completada correctamente.
Aplicación    http://localhost:8000
API           http://localhost:8000/api/equipos
Salud         http://localhost:8000/up
Detener       docker compose down
Iniciar       docker compose up -d --wait'
