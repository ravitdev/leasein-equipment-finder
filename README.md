# leasein-equipment-finder

Aplicación web para consultar equipos tecnológicos de alquiler, filtrar por subcadena y validar por coincidencia exacta códigos pegados desde Excel.

Escribe un código por línea o pega una columna de Excel y pulsa **Filtrar por códigos pegados**. La tabla muestra los equipos cuyo código contiene al menos una de las entradas. Puedes combinar filtros de columna, ordenar, paginar y copiar los códigos sin coincidencia exacta.

## Consulta y actualización del inventario

Para evitar descargar todo el inventario en cada búsqueda, la aplicación consulta `GET /api/equipos` al abrir o recargar la página y al reintentar una carga fallida. Los filtros visuales, el ordenamiento, la paginación y la limpieza se ejecutan en memoria. Cada búsqueda válida solo envía `POST /api/validar-equipos` para validar la existencia exacta. La tabla y el resumen conservan la última búsqueda aplicada mientras editas los códigos o si falla la validación.

**Limitación conocida.** Si otro sistema modifica el inventario, la validación puede reflejar cambios que aún no aparecen en la tabla. Recarga la página para actualizarla.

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
docker compose run --rm --no-deps app php artisan db:seed
docker compose up -d --wait
```

Abre [http://localhost:8000](http://localhost:8000). Vite sirve los recursos en el puerto 5173 y actualiza Vue al guardar cambios.

El archivo `.env` es local. Genera la clave una sola vez. Los valores de PostgreSQL son de desarrollo y se usan al inicializar el volumen. Laravel se conecta a `db:5432` por la red de Compose. La base de datos no publica puertos en Windows.

## Uso diario

- Iniciar con `docker compose up -d --wait`.
- Consultar el estado con `docker compose ps`.
- Detener con `docker compose down`. Los volúmenes conservan los datos y las dependencias.

El código se comparte con los contenedores. Las carpetas `vendor` y `node_modules` usan volúmenes Linux separados. Si cambian los archivos de bloqueo, repite los comandos de instalación de Composer y npm con los servicios detenidos.

## Datos de desarrollo

Para actualizar una instalación existente con los servicios activos, ejecuta desde la raíz:

```powershell
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

El seeder carga 100 equipos ficticios en una tabla vacía. Al repetirlo conserva los códigos existentes y sus datos.

## Pruebas y verificaciones

Con los servicios activos, crea la base exclusiva de PHPUnit una sola vez por volumen, incluso si PostgreSQL ya estaba inicializado. Este comando usa el usuario de `.env.example`.

```powershell
docker compose exec db createdb -U leasein leasein_test
```

Las pruebas de la API verifican la conexión a `leasein_test` antes de reconstruir su esquema. Crean sus propios datos sin ejecutar el seeder.

```powershell
docker compose exec app php artisan test
docker compose exec node node --test "tests/js/*.test.js"
docker compose exec app php artisan migrate:status
docker compose exec node npm run build
```

## API

### GET /api/equipos

Devuelve todos los equipos ordenados por código ascendente (HTTP 200), o `[]` si la tabla está vacía. Ejemplo con un registro:

```json
[{"id":1,"codigo":"EQ001","tipo":"Laptop","cliente":null,"estado":"Disponible","fecha_entrega":null}]
```

### POST /api/validar-equipos

Envía un cuerpo `application/json` con una lista no vacía de cadenas de hasta 50 caracteres. Los valores vacíos, incluidos los que solo contienen espacios, y los tipos inválidos generan un HTTP 422 con errores en español.

```json
{"codigos":[" eq001 ","EQ00","EQ002","EQ001","EQ999"]}
```

Respuesta HTTP 200 con los datos de demostración:

```json
{"encontrados":["EQ001","EQ002"],"no_encontrados":["EQ00","EQ999"]}
```

La existencia exige coincidencia exacta. Por decisión de esta solución, se recortan los espacios exteriores, se convierte a mayúsculas y se eliminan duplicados conservando el orden de la primera aparición en cada grupo. El filtro por subcadena corresponde a la interfaz.
