<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$deployment = dirname(__DIR__, 3).'/apps/erp-baja-deploy';
$appRoot = readlink($deployment.'/current');

if ($appRoot === false) {
    http_response_code(503);
    return;
}

if (is_file($appRoot.'/.revision')) {
    header('X-ERP-Release: '.trim(file_get_contents($appRoot.'/.revision')));
}

if (is_file($maintenance = $appRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appRoot.'/vendor/autoload.php';
$app = require $appRoot.'/bootstrap/app.php';
$app->usePublicPath(is_file($appRoot.'/public/build/manifest.json') ? $appRoot.'/public' : __DIR__);
$app->handleRequest(Request::capture());
