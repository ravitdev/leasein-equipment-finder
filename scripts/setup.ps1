$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $false

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f compose.yaml @args *> $null
    if ($LASTEXITCODE -ne 0) { throw $hint }
}

Push-Location -LiteralPath (Join-Path $PSScriptRoot '..')
try {
    Write-Host '[1/8] Verificando Docker y Compose...'
    if (!(Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Instala Docker con Compose.' }
    docker info *> $null
    if ($LASTEXITCODE -ne 0) { throw 'Inicia Docker Desktop con contenedores Linux.' }
    $helpText = docker compose up --help 2>$null
    if ($LASTEXITCODE -ne 0 -or !($helpText -match '--wait-timeout')) {
        throw 'Actualiza Docker Compose para usar --wait y --wait-timeout.'
    }

    Write-Host '[2/8] Preparando el entorno local...'
    foreach ($file in 'compose.yaml','Dockerfile','.env.example','artisan','bootstrap/app.php','composer.json','composer.lock','package.json','package-lock.json','vite.config.js','resources/js/app.js','scripts/local.php') {
        if (!(Test-Path -LiteralPath $file -PathType Leaf)) { throw "Falta $file. Revisa la copia del repositorio." }
    }
    if (!(Test-Path -LiteralPath .env)) { [IO.File]::Copy("$PWD/.env.example", "$PWD/.env") }
    $hint = 'Comprueba .env y compose.yaml con docker compose config --quiet.'
    Invoke-Compose config --quiet

    Write-Host '[3/8] Construyendo la imagen PHP...'
    $hint = 'Revisa la red y el espacio de Docker. Prueba docker compose build app.'
    Invoke-Compose build app

    Write-Host '[4/8] Instalando dependencias y preparando Laravel...'
    $hint = 'Revisa la red, composer.lock y los permisos de storage y bootstrap/cache.'
    Invoke-Compose run --rm --no-deps -T app composer install --no-interaction --no-progress
    $hint = 'Revisa .env y sus permisos. Se requiere APP_ENV=local, pgsql en db:5432, DB_DATABASE=leasein, sin DB_URL ni cache de Laravel.'
    Invoke-Compose run --rm --no-deps -T app php scripts/local.php prepare
    $hint = 'Revisa la red y package-lock.json. Prueba docker compose run --rm node npm ci.'
    Invoke-Compose run --rm --no-deps -T node sh -ec 'test -x node_modules/.bin/vite && cmp -s package-lock.json node_modules/.setup-lock || { npm ci && cp package-lock.json node_modules/.setup-lock; }'

    Write-Host '[5/8] Esperando a PostgreSQL...'
    $hint = 'PostgreSQL no responde. Revisa docker compose logs db y las variables locales.'
    Invoke-Compose up -d --wait --wait-timeout 90 db

    Write-Host '[6/8] Aplicando migraciones y comprobando el inventario...'
    $hint = 'Revisa la base local leasein, las credenciales de .env y el estado de las migraciones.'
    Invoke-Compose run --rm --no-deps -T app php scripts/local.php database

    Write-Host '[7/8] Iniciando Laravel y Vite...'
    $hint = 'Comprueba los puertos 8000 y 5173 y revisa docker compose ps.'
    Invoke-Compose up -d --wait --wait-timeout 90

    Write-Host '[8/8] Verificando la web, la API, /up y Vite...'
    $hint = 'Fallo en la web, API, /up o Vite. Revisa docker compose logs app node.'
    Invoke-Compose exec -T app php scripts/local.php check

    Write-Host @'
Instalacion completada correctamente.
Aplicacion    http://localhost:8000
API           http://localhost:8000/api/equipos
Salud         http://localhost:8000/up
Detener       docker compose down
Iniciar       docker compose up -d --wait
'@
} catch {
    [Console]::Error.WriteLine("Error: $($_.Exception.Message)")
    exit 1
} finally {
    Pop-Location
}
