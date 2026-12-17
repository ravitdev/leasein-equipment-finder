<?php

// Solo para el contenedor de desarrollo. Ambas plataformas usan las mismas garantías.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

chdir(dirname(__DIR__));

function stopSetup(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

function checkServices(): void
{
    // Vite valida el encabezado Host. Usa el mismo nombre que el navegador.
    $context = stream_context_create(['http' => [
        'timeout' => 2, 'follow_location' => 0, 'header' => 'Host: localhost',
    ]]);
    $checks = [
        'http://app:8000/up' => 'html',
        'http://app:8000/api/equipos' => null,
        'http://node:5173/@vite/client' => 'createHotContext',
        'http://node:5173/resources/js/app.js' => 'createApp',
        'http://app:8000/' => 'localhost:5173/resources/js/app.js',
    ];
    $deadline = time() + 90;
    foreach ($checks as $url => $expected) {
        do {
            $body = @file_get_contents($url, false, $context);
            $status = http_get_last_response_headers()[0] ?? '';
            if (str_contains($status, ' 200 ') && $body !== false &&
                ($expected === null ? is_array(json_decode($body)) : str_contains($body, $expected))) {
                continue 2;
            }
            sleep(1);
        } while (time() < $deadline);
        stopSetup("Sin respuesta válida en $url. Revisa docker compose logs app node.");
    }
}

if (($argv[1] ?? '') === 'check') {
    checkServices();
    exit(0);
}

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$db = config('database.connections.pgsql');
if ($app->configurationIsCached() || !$app->environment('local') ||
    config('database.default') !== 'pgsql' || !in_array($db['url'], [null, ''], true) ||
    $db['host'] !== 'db' || (string) $db['port'] !== '5432' || $db['database'] !== 'leasein') {
    stopSetup('Configuración insegura. Usa APP_ENV=local, pgsql en db:5432, DB_DATABASE=leasein, sin DB_URL ni caché de configuración.');
}

if ($argv[1] === 'prepare') {
    if (config('app.key') === null || config('app.key') === '') {
        $env = file_get_contents('.env');
        $pattern = '/^[ \t]*(?:export[ \t]+)?APP_KEY[ \t]*=[^\r\n]*/m';
        $line = 'APP_KEY=base64:'.base64_encode(Illuminate\Encryption\Encrypter::generateKey(config('app.cipher')));
        $updated = preg_replace($pattern, $line, $env, -1, $count);
        if ($count > 1) {
            stopSetup('Hay varias entradas APP_KEY. Conserva una sola en .env.');
        }
        if (!$count) {
            $newline = str_contains($env, "\r\n") ? "\r\n" : "\n";
            $updated .= $newline.$line.$newline;
        }
        if (file_put_contents('.env', $updated, LOCK_EX) !== strlen($updated)) {
            stopSetup('No se pudo guardar APP_KEY. Revisa los permisos de .env.');
        }
    } else {
        $app->make('encrypter');
    }
    exit(0);
}

if ($argv[1] !== 'database' || DB::selectOne('select current_database() as name')->name !== 'leasein') {
    stopSetup('No se pudo confirmar la base local leasein.');
}
if ($kernel->call('migrate', ['--no-interaction' => true]) !== 0) {
    stopSetup('Revisa las migraciones pendientes con php artisan migrate:status.');
}
if (!DB::table('equipos')->exists()) {
    if ($kernel->call('db:seed', ['--no-interaction' => true]) !== 0 || DB::table('equipos')->count() !== 100) {
        stopSetup('No se pudo completar la carga de los 100 equipos.');
    }
}
