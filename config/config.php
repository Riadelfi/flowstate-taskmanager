<?php
declare(strict_types=1);

/**
 * Main application & database configuration.
 *
 * Precedence for database settings:
 *   1. config/config.local.php (recommended for Alwaysdata / shared hosting)
 *   2. Environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS)
 *   3. Safe local defaults
 */

$defaults = [
    'app_name' => 'FlowState TaskManager',
    'app_short_name' => 'FlowState',
    'app_author' => 'Riad Rahimbayov',
    'timezone' => 'UTC',
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'flowstate',
        'user' => getenv('DB_USER') ?: 'flowstate_user',
        'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : 'flowstate_pass',
        'charset' => 'utf8mb4',
    ],
];

$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $local = require $localConfigPath;
    if (is_array($local)) {
        if (isset($local['db']) && is_array($local['db'])) {
            $defaults['db'] = array_merge($defaults['db'], $local['db']);
            unset($local['db']);
        }
        $defaults = array_merge($defaults, $local);
    }
}

return $defaults;
