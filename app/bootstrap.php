<?php
declare(strict_types=1);

define('APP_VERSION', '1.0.0');
define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('STORAGE_DIR', ROOT_DIR . '/storage');
define('UPLOADS_DIR', ROOT_DIR . '/uploads');

// Configuração opcional (copie config.exemplo.php para config.php)
if (is_file(ROOT_DIR . '/config.php')) {
    require ROOT_DIR . '/config.php';
}
defined('DEBUG') || define('DEBUG', false);
defined('DB_FILE') || define('DB_FILE', STORAGE_DIR . '/conecta.sqlite');

// Hospedagem sem disco permanente (Vercel): banco Postgres e arquivos no Supabase.
// Definidos por variáveis de ambiente; sem elas, a plataforma usa SQLite e a pasta uploads.
function env_value(string $k): string
{
    $v = getenv($k);
    if ($v === false || $v === '') $v = $_ENV[$k] ?? $_SERVER[$k] ?? '';
    return trim((string)$v);
}
defined('DATABASE_URL') || define('DATABASE_URL', env_value('DATABASE_URL'));
defined('SUPABASE_URL') || define('SUPABASE_URL', rtrim(env_value('SUPABASE_URL'), '/'));
defined('SUPABASE_SERVICE_KEY') || define('SUPABASE_SERVICE_KEY', env_value('SUPABASE_SERVICE_ROLE_KEY') ?: env_value('SUPABASE_SECRET_KEY'));
defined('SUPABASE_BUCKET') || define('SUPABASE_BUCKET', env_value('SUPABASE_BUCKET') ?: 'conecta');

error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
if (is_dir(STORAGE_DIR . '/logs') && is_writable(STORAGE_DIR . '/logs')) {
    ini_set('error_log', STORAGE_DIR . '/logs/php-error.log');
}
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/storage.php';
require APP_DIR . '/lib/media.php';
require APP_DIR . '/lib/content.php';

set_exception_handler(function (Throwable $e) {
    error_log('[conecta] ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (is_api_request()) {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => DEBUG ? $e->getMessage() : 'Erro interno. Tente novamente.']);
        return;
    }
    echo '<!doctype html><meta charset="utf-8"><title>Erro</title><body style="font-family:system-ui;padding:40px;color:#100918">';
    echo '<h1 style="font-weight:800">Algo não saiu como esperado.</h1><p>Tente novamente em instantes.</p>';
    if (DEBUG) echo '<pre style="white-space:pre-wrap">' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
});

function app_run(): void
{
    $path = request_path();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    send_security_headers();

    if (!app_installed()) {
        require APP_DIR . '/routes/install.php';
        install_dispatch($path, $method);
        return;
    }
    if ($path === '/instalar') {
        redirect('/admin');
    }
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        require APP_DIR . '/routes/admin.php';
        require APP_DIR . '/routes/api.php';
        admin_dispatch($path, $method);
        return;
    }
    require APP_DIR . '/routes/public.php';
    public_dispatch($path, $method);
}
