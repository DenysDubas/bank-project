<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// PHP 8.5: не виводити E_DEPRECATED у тіло відповіді (ламає JSON), доки Laravel core не переходить на Pdo\Mysql::ATTR_SSL_CA
error_reporting(E_ALL & ~(E_DEPRECATED | E_USER_DEPRECATED));

if (file_exists($maintenance = __DIR__ . '/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/../vendor/autoload.php';

(require_once __DIR__ . '/../bootstrap/app.php')
    ->handleRequest(Request::capture());
