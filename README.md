# leasein-equipment-finder

Aplicación web para consultar equipos tecnológicos de alquiler, filtrar por subcadena y validar por coincidencia exacta códigos pegados desde Excel.

Esta etapa incluye el entorno local y una pantalla de prueba con Vue 3 y PrimeVue. Las consultas y validaciones aún no están implementadas.

## Primera ejecución

Necesitas Git, Docker Desktop con contenedores Linux y Docker Compose. Deja libres los puertos 8000 y 5173. Ejecuta los comandos en PowerShell desde la raíz de una copia limpia que incluya esta configuración.

```powershell
Copy-Item .env.example .env
docker compose config --quiet
docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm node npm ci
docker compose up -d --wait db
docker compose run --rm --no-deps app php artisan migrate
docker compose up -d --wait
```

Abre [http://localhost:8000](http://localhost:8000). Al pulsar el botón, el contador debe aumentar. Vite sirve los recursos en el puerto 5173 y actualiza Vue al guardar cambios.

El archivo `.env` es local. Genera la clave una sola vez. Los valores de PostgreSQL son de desarrollo y se usan al inicializar el volumen. Laravel se conecta a `db:5432` por la red de Compose. La base de datos no publica puertos en Windows.

## Uso diario

- Iniciar con `docker compose up -d --wait`.
- Consultar el estado con `docker compose ps`.
- Detener con `docker compose down`. Los volúmenes conservan los datos y las dependencias.

El código se comparte con los contenedores. Las carpetas `vendor` y `node_modules` usan volúmenes Linux separados. Si cambian los archivos de bloqueo, repite los comandos de instalación de Composer y npm con los servicios detenidos.

## Verificaciones

Con los servicios activos, ejecuta cada comando desde la raíz.

```powershell
docker compose exec app php artisan migrate:status
docker compose exec app php artisan test
docker compose exec node npm run build
```

Las pruebas iniciales no consultan datos. PHPUnit tiene reservada la configuración de PostgreSQL para `leasein_test`, una base independiente que aún no se crea.
