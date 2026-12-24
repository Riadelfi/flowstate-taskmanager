<?php
declare(strict_types=1);

/**
 * Application bootstrap: PSR-4 autoloader, configuration, timezone, and session startup.
 */

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

$appConfig = require APP_ROOT . '/config/config.php';

if (!empty($appConfig['timezone'])) {
    date_default_timezone_set((string) $appConfig['timezone']);
}

App\Core\Database::configure($appConfig['db']);
App\Core\Session::start();

set_exception_handler(static function (Throwable $e) use ($appConfig): void {
    error_log('[FlowState Uncaught] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $appName = App\Core\Helpers::e((string) ($appConfig['app_name'] ?? 'FlowState TaskManager'));
    $safeMsg = ($e instanceof RuntimeException)
        ? App\Core\Helpers::e($e->getMessage())
        : 'An unexpected server error occurred. Please check the server logs and try again.';
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1.0\"><title>Error · {$appName}</title>"
        . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f4f6fb;color:#0f172a;margin:0;display:grid;place-items:center;min-height:100vh;padding:1.5rem;}'
        . '.box{max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:2rem;box-shadow:0 10px 28px rgba(15,23,42,.08);}'
        . 'h1{margin:0 0 .5rem;font-size:1.35rem;color:#991b1b;}p{margin:0 0 1rem;color:#475569;line-height:1.6;}'
        . 'code{background:#f1f5f9;padding:.15rem .35rem;border-radius:4px;font-size:.9em;}a{color:#4f46e5;font-weight:600;text-decoration:none;}</style>'
        . "</head><body><main class=\"box\"><h1>Application Error</h1><p>{$safeMsg}</p>"
        . '<p>If you just deployed the project, ensure MySQL is running, <code>sql/schema.sql</code> and <code>sql/seed.sql</code> are imported, and <code>config/config.local.php</code> has your database credentials.</p>'
        . '<p><a href="index.php">&larr; Return to Dashboard</a></p></main></body></html>';
    exit(1);
});
