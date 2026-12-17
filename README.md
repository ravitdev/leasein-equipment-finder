# leasein-equipment-finder

[Abrir aplicación](https://leasein-equipment-finder-production.up.railway.app/) · [Consultar API de equipos](https://leasein-equipment-finder-production.up.railway.app/api/equipos) · [Comprobar estado del servicio](https://leasein-equipment-finder-production.up.railway.app/up)

Aplicación web para consultar equipos tecnológicos de alquiler y comprobar códigos pegados desde Excel. Permite localizar equipos por fragmentos de código y detectar qué códigos completos faltan en el inventario.

La aplicación está desplegada en Railway con PostgreSQL alojado en Neon.

## Inicio rápido con Docker

Necesitas Git, conexión a internet, los puertos 8000 y 5173 libres y Docker con Compose compatible con `up --wait --wait-timeout`. Inicia Docker Desktop con contenedores Linux o, en Linux, Docker Engine con el complemento Compose. PHP, Composer, Node.js y PostgreSQL se ejecutan en Docker.

### Windows PowerShell 5.1 o PowerShell 7

```powershell
git clone https://github.com/ravitdev/leasein-equipment-finder.git
cd leasein-equipment-finder
.\scripts\setup.ps1
```

Si la política de ejecución bloquea el script, revisa su contenido y ejecuta `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup.ps1` desde la raíz. El cambio solo se aplica a ese proceso.

### Linux y macOS

```bash
git clone https://github.com/ravitdev/leasein-equipment-finder.git
cd leasein-equipment-finder
bash scripts/setup.sh
```

El script prepara `.env`, construye la imagen PHP, instala las dependencias y espera a que PostgreSQL esté listo. Aplica las migraciones pendientes y carga los datos de demostración solo si la tabla está vacía. Al terminar comprueba Laravel, la API, `/up` y los recursos de Vite.

Abre [http://localhost:8000](http://localhost:8000). En una instalación limpia verás **100 equipos**, con 10 en la primera página.

- Para detener los servicios, ejecuta `docker compose down` desde la raíz.
- Para volver a iniciarlos, ejecuta `docker compose up -d --wait`.

Si se interrumpe la instalación, corrige el problema y repite el script. Conserva el archivo `.env` y solo genera `APP_KEY` si falta o está vacía. Si ya hay equipos, conserva los cambios y las bajas. Usa la configuración local de `.env.example` sin `DB_URL` ni caché de configuración de Laravel.

## Uso

Copia una columna de Excel o escribe un código por línea y pulsa **Filtrar por códigos pegados**. Si pegas varias columnas, la aplicación rechaza el bloque para evitar ambigüedades.

```text
EQ00
EQ001
EQ999
```

Con los datos de demostración, la tabla muestra **9 equipos** (EQ001 a EQ009) porque sus códigos contienen `EQ00`. Solo **EQ001** existe como código completo. Por eso el resumen permite copiar `EQ00` y `EQ999` como códigos sin coincidencia exacta.

- Se recortan los espacios exteriores, se ignoran líneas vacías y se convierten las cadenas a mayúsculas. Se conserva la primera aparición de cada código y se mantienen los ceros iniciales. La API exige cadenas no vacías de hasta 50 caracteres.
- Los códigos pegados se combinan con **OR**. Basta con que el código del equipo contenga una de las entradas. Los filtros de código, cliente, tipo, estado y fecha se combinan con **AND**. Cada fila debe cumplir todos los filtros activos, sin alterar el resumen de validación.
- Las fechas se muestran y filtran como `DD/MM/YYYY` y se ordenan cronológicamente. La tabla permite ordenar por columna y elegir 10, 25 o 50 filas por página.
- La última búsqueda aplicada se conserva mientras editas el texto o si falla la validación. **Limpiar filtros** restaura el inventario cargado.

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

### Filtrado local y validación en el servidor

El contrato de la prueba requiere que `GET /api/equipos` devuelva todo el inventario. El navegador lo descarga al abrir o recargar la página y al reintentar una carga fallida. Para que la interacción sea inmediata, filtra por subcadena, ordena y pagina en memoria, sin nuevas consultas. La tabla considera todas las entradas normalizadas, incluso si no existen como códigos completos.

El frontend comprueba que haya códigos válidos, su longitud y que el pegado corresponda a una columna. Cada búsqueda válida envía solo `POST /api/validar-equipos`. Laravel valida de forma independiente la estructura, los tipos y la longitud, normaliza los códigos y comprueba su existencia exacta en PostgreSQL mediante una única consulta parametrizada con `whereIn`. El resumen conserva el orden de entrada dentro de cada grupo.

**Escalabilidad y vigencia de los datos.** Si otro sistema modifica el inventario, la validación exacta puede reflejar cambios aún ausentes de la tabla. Recarga la página para actualizarla. El coste de la descarga inicial y el uso de memoria crecen con el inventario. Para volúmenes mayores se podría ampliar el contrato de la API y trasladar el filtrado y la paginación al servidor.

La API es de consulta y validación, sin autenticación. Usa datos ficticios en una demostración pública.

## Instalación manual paso a paso

Esta alternativa usa los mismos requisitos del [inicio rápido](#inicio-rápido-con-docker). Si ya ejecutaste el script correctamente, pasa a [uso diario](#uso-diario).

### 1. Clonar y preparar el entorno

Abre PowerShell en Windows o una terminal en Linux o macOS. Comprueba que `docker info` y `docker compose version` respondan y clona el repositorio:

```powershell
git clone https://github.com/ravitdev/leasein-equipment-finder.git
cd leasein-equipment-finder
```

En la raíz del proyecto, crea el archivo `.env` solo si aún no existe. Elige el comando de tu sistema. Los demás pasos son comunes a los tres sistemas.

| Sistema | Comando |
| --- | --- |
| Windows PowerShell | `Copy-Item .env.example .env` |
| Linux y macOS | `cp .env.example .env` |

Los valores de `.env.example` permiten iniciar el entorno sin editar credenciales. Mantén `.env` fuera de Git.

| Variables locales | Uso |
| --- | --- |
| `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000` | Entorno, diagnóstico local y dirección de la aplicación. |
| `APP_KEY` | Clave de cifrado que se genera una sola vez en el siguiente paso. |
| `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432` | Conexión desde Laravel a PostgreSQL dentro de la red de Compose. |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Laravel y Compose comparten estos valores. PostgreSQL los usa al inicializar un volumen vacío. |

### 2. Construir la imagen e instalar dependencias

Compose construye la imagen de PHP y descarga las imágenes de Node.js y PostgreSQL al usarlas por primera vez. Composer y npm instalan las versiones de los archivos de bloqueo. Ejecuta `key:generate` solo si `APP_KEY` está vacía.

```powershell
docker compose config --quiet
docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose run --rm node npm ci
```

### 3. Crear las tablas, cargar los datos e iniciar

Antes de migrar, confirma la conexión local de la tabla anterior y la ausencia de `DB_URL`. Ejecuta `db:seed` solo para cargar la demostración en una tabla vacía.

```powershell
docker compose up -d --wait db
docker compose run --rm --no-deps app php artisan migrate
docker compose run --rm --no-deps app php artisan db:seed
docker compose up -d --wait
```

Abre [la aplicación local](http://localhost:8000). En una instalación nueva verás 100 equipos, con 10 filas en la primera página. [La API](http://localhost:8000/api/equipos) devuelve el arreglo completo y [el control de salud](http://localhost:8000/up) debe responder con HTTP 200. Vite sirve los recursos en el puerto 5173. PostgreSQL no publica su puerto en el equipo anfitrión.

### Uso diario

- Inicia con `docker compose up -d --wait` y consulta el estado con `docker compose ps`.
- Reinicia los servicios con `docker compose restart`. Si cambiaste variables de entorno, vuelve a ejecutar `docker compose up -d --wait`.
- Detén con `docker compose down`. Los volúmenes nombrados `postgres_data`, `vendor` y `node_modules` conservan la base y las dependencias. Evita `down -v` si necesitas conservar los datos.
- Para aplicar migraciones pendientes, ejecuta `docker compose exec app php artisan migrate`. El seeder manual omite los códigos existentes, pero puede reponer códigos eliminados.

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

### Solución de problemas

| Síntoma | Qué comprobar |
| --- | --- |
| Docker no responde | Inicia Docker Desktop o el servicio de Docker Engine. Comprueba `docker info` antes de repetir el comando. |
| Puerto 8000 o 5173 ocupado | Identifica el proceso con `Get-NetTCPConnection -LocalPort 8000,5173 -State Listen` en PowerShell o `lsof -nP -iTCP:8000 -iTCP:5173 -sTCP:LISTEN` en Linux o macOS. Libera el puerto solo si controlas el proceso. |
| PostgreSQL aún no acepta conexiones | Ejecuta `docker compose up -d --wait db` y revisa `docker compose logs db`. Cuando esté disponible, repite la migración. Cambiar las variables de inicialización no actualiza un volumen existente. |
| Falta `vendor/autoload.php` o un paquete de npm | Detén los servicios con `docker compose down`, repite el comando de `composer install` o `npm ci` del paso 2 y vuelve a iniciar. Conserva la clave existente. |
| Falta la clave de Laravel | Comprueba que exista `.env`. Si `APP_KEY` está vacía, ejecuta el comando `key:generate` del paso 2 y reinicia `app`. |
| Vite no carga la interfaz | Ejecuta `docker compose up -d node`, revisa `docker compose logs node` y comprueba que el puerto 5173 esté disponible. |
| Falta `leasein_test` | Ejecuta el comando `createdb` de la sección de pruebas con `db` activo y vuelve a ejecutar PHPUnit. |
| Cambió el Dockerfile de desarrollo | Reconstruye la imagen y levanta los servicios con `docker compose up -d --build --wait`. Si cambiaron los archivos de bloqueo, reinstala también las dependencias. |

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
2. Conecta el repositorio de GitHub a Railway y selecciona `main` como rama de despliegue. Usa la raíz del proyecto, donde `railway.json` indica que la imagen se construye con `Dockerfile.production`. Genera el dominio público HTTPS y configura las variables antes de iniciar el despliegue.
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
