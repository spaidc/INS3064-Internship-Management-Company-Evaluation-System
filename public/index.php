<?php

declare(strict_types=1);

// The only entry point for the browser: .htaccess sends every address here.

use App\Core\App;

ini_set('display_errors', '0');

$root = dirname(__DIR__);
$problem = null;
if (!is_file($root . '/vendor/autoload.php')) {
    $problem = 'Chưa cài thư viện. Hãy chạy "composer install" trong thư mục dự án.';
} elseif (!is_file($root . '/config/.env')) {
    $problem = 'Thiếu file config/.env. Hãy sao chép từ config/.env.example.';
}
if ($problem !== null) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit($problem);
}

require $root . '/app/bootstrap.php';

App::run();
