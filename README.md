# leasein-equipment-finder

Aplicación web para consultar equipos tecnológicos de alquiler y comprobar códigos pegados desde Excel. Permite localizar equipos por fragmentos de código y detectar qué códigos completos faltan en el inventario.

## Uso

Copia una columna de Excel o escribe un código por línea y pulsa **Filtrar por códigos pegados**. Si pegas varias columnas, la aplicación rechaza el bloque para evitar ambigüedades.

```text
EQ00
EQ001
EQ999
```

Con los datos de demostración, la tabla muestra **9 equipos** (EQ001 a EQ009). La API reconoce únicamente **EQ001** como código exacto. Puedes copiar EQ00 y EQ999 desde el resumen para revisarlos.

- Se recortan los espacios exteriores, se ignoran líneas vacías y se convierten las cadenas a mayúsculas. Se conserva la primera aparición de cada código y se mantienen los ceros iniciales. La API exige cadenas no vacías de hasta 50 caracteres.
- La tabla muestra equipos cuyo código contiene cualquiera de las entradas. Los filtros de código, cliente, tipo, estado y fecha se combinan entre sí y refinan la tabla sin alterar el resumen.
- Las fechas se muestran y filtran como `DD/MM/YYYY` y se ordenan cronológicamente. La tabla permite ordenar por columna y elegir 10, 25 o 50 filas por página.
- Editar el texto o fallar una validación conserva la última búsqueda aplicada. **Limpiar filtros** restaura el inventario cargado.

## Arquitectura y límites

Monolito Laravel 13 con PHP 8.4, Eloquent y PostgreSQL 17. Una vista Blade monta Vue 3 con Composition API, JavaScript y PrimeVue 4 DataTable con tema Aura. Vite 8 compila los recursos con Node.js 24. El navegador usa Fetch para acceder a la API del mismo origen.

| Ruta | Responsabilidad |
| --- | --- |
| `routes/api.php`, `app/Http/` | Rutas, validación de entrada y consultas HTTP |
| `app/Models/Equipment.php`, `database/` | Modelo, migraciones y datos de demostración |
| `resources/js/`, `resources/css/` | Componentes, estado de búsqueda, cliente HTTP, procesamiento de códigos y estilos |
| `tests/Feature/`, `tests/Unit/`, `tests/js/` | Pruebas del backend y del frontend |
| `compose.yaml`, `Dockerfile` | Entorno de desarrollo |
| `Dockerfile.production`, `docker/`, `railway.json` | Imagen de producción, Apache y predespliegue |

El inventario se descarga al abrir o recargar la página y al reintentar una carga fallida. Los filtros, el ordenamiento y la paginación se ejecutan en memoria. Cada búsqueda válida envía solo un POST. El servidor consulta los códigos exactos en una única consulta parametrizada y conserva el orden de entrada dentro de cada grupo.

**Limitación conocida.** El coste de la carga inicial y el consumo de memoria crecen con el inventario. Si otro sistema modifica los datos, la validación puede reflejar cambios aún ausentes de la tabla. Recarga la página para actualizarla. La API es de consulta y validación, sin autenticación. Usa datos ficticios en una demostración pública.

## Instalación local

Requiere Git y Docker Desktop con contenedores Linux y Docker Compose, conexión a internet para la instalación y puertos 8000 y 5173 libres. Los comandos usan PowerShell. PHP, Composer, Node.js y PostgreSQL se ejecutan en Docker.

```powershell
git clone -b chore/production-setup https://github.com/ravitdev/leasein-equipment-finder.git
cd leasein-equipment-finder
Copy-Item .env.example .env
docker compose config --quiet
docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm node npm ci
docker compose up -d --wait db
docker compose run --rm --no-deps app php artisan migrate
docker compose run --rm --no-deps app php artisan db:seed
docker compose up -d --wait
```

Tras integrar la rama en `main`, puedes clonar la rama principal omitiendo `-b chore/production-setup`. Abre [localhost:8000](http://localhost:8000). Vite sirve los recursos en el puerto 5173. PostgreSQL solo se expone en la red de Compose como `db:5432`.

### Uso diario

- Inicia con `docker compose up -d --wait` y consulta el estado con `docker compose ps`.
- Detén con `docker compose down`. Los volúmenes conservan PostgreSQL, `vendor` y `node_modules`.
- Para una instalación existente, ejecuta `docker compose exec app php artisan migrate` y, si deseas los datos de ejemplo, `docker compose exec app php artisan db:seed`. El seeder inserta 100 equipos en una tabla vacía y omite los códigos existentes sin sobrescribirlos.

### Pruebas

Con los servicios activos, crea la base independiente de PHPUnit una vez por volumen. El comando usa el usuario de desarrollo de `.env.example`.

```powershell
docker compose exec db createdb -U leasein leasein_test
```

Las pruebas de la API verifican la conexión a `leasein_test` antes de reconstruir su esquema. Crean sus propios registros.

```powershell
docker compose exec app php artisan test
docker compose exec node node --test "tests/js/*.test.js"
docker compose exec node npm run build
```

## API REST

### GET /api/equipos

Devuelve HTTP 200 y todos los equipos ordenados por código ascendente, o `[]` si la tabla está vacía. Ejemplo con un registro:

```json
[{"id":1,"codigo":"EQ001","tipo":"Laptop","cliente":null,"estado":"Disponible","fecha_entrega":null}]
```

### POST /api/validar-equipos

Envía `Content-Type: application/json` y `Accept: application/json` con una lista no vacía de cadenas. Una entrada inválida devuelve HTTP 422 con errores en español.

```json
{"codigos":["EQ00"," eq001 ","EQ999","EQ001"]}
```

Respuesta HTTP 200 con los equipos de demostración:

```json
{"encontrados":["EQ001"],"no_encontrados":["EQ00","EQ999"]}
```

## Despliegue manual en Railway con Neon

1. Crea una base PostgreSQL 17 en Neon. Copia la URI directa de conexión del rol que podrá ejecutar migraciones. Usa el formato `postgresql://usuario:contraseña@host/base?sslmode=require` con los valores reales codificados para URL. Conserva el nombre completo del host. No pegues el comando `psql` ni comillas en la variable.
2. Conecta el repositorio de GitHub a un servicio de Railway desde la raíz del proyecto. Selecciona una rama que incluya `railway.json` y `Dockerfile.production`. Genera el dominio público HTTPS y configura las variables antes de iniciar el despliegue.
3. Genera una clave exclusiva para producción una sola vez desde la instalación local. Copia la salida completa, incluido el prefijo `base64:`, al campo privado `APP_KEY` en Railway. El comando solo muestra la clave y no modifica `.env`.

```powershell
docker compose run --rm --no-deps app php artisan key:generate --show
```

4. Configura estas variables en Railway. Sustituye los tres marcadores entre ángulos y conserva los secretos fuera del repositorio.

```dotenv
APP_NAME="Leasein Equipment Finder"
APP_ENV=production
APP_KEY=<clave generada>
APP_DEBUG=false
APP_URL=<URL pública HTTPS sin barra final>
APP_LOCALE=es
LOG_CHANNEL=stderr
LOG_LEVEL=warning
DB_CONNECTION=pgsql
DB_URL=<URI directa de Neon con sslmode=require>
DB_SSLMODE=require
SESSION_DRIVER=cookie
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
SEED_DEMO_DATA=false
```

5. Para cargar los 100 equipos de demostración, establece `SEED_DEMO_DATA=true` en el primer despliegue y vuelve a `false` después. El comando previo `sh docker/pre-deploy.sh` ejecuta `php artisan migrate --force` y solo con ese valor activa `php artisan db:seed --class=EquipmentSeeder --force`. Si falla, revisa los registros y los permisos del rol.
6. Despliega y comprueba `/up`, `/` y `/api/equipos` en el dominio público. El control de salud usa `/up` con 120 segundos de espera y hasta tres reinicios ante fallos. La consulta de equipos permite verificar además la conexión a la base.

La imagen compila con los archivos de bloqueo y sirve `public/` mediante Apache. Railway proporciona `PORT` (8080 por defecto en local). Apache reconoce HTTPS a través de `X-Forwarded-Proto` del proxy. No se necesitan Vite ni Node.js durante la ejecución. La caché de archivos es local y efímera. Las sesiones usan cookies cifradas, por lo que debe mantenerse estable la clave de producción.
