<?php
declare(strict_types=1);

/**
 * Copy this file to `config/config.local.php` and fill in your credentials
 * (for example, your Alwaysdata MySQL host, database name, user, and password).
 * Never commit `config.local.php` with real passwords to a public repository.
 */
return [
    'timezone' => 'Asia/Baku',
    'db' => [
        'host' => 'mysql-youraccount.alwaysdata.net',
        'port' => 3306,
        'name' => 'youraccount_flowstate',
        'user' => 'youraccount',
        'pass' => 'REPLACE_WITH_YOUR_MYSQL_PASSWORD',
        'charset' => 'utf8mb4',
    ],
];
