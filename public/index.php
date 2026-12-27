<?php

declare(strict_types=1);

// The only entry point for the browser. M1-03 replaces the page below with the router.

$root = dirname(__DIR__);

$problem = null;
if (!is_file($root . '/vendor/autoload.php')) {
    $problem = 'Chưa cài thư viện. Hãy chạy "composer install" trong thư mục dự án.';
} else {
    require $root . '/vendor/autoload.php';
    try {
        App\Core\Env::load($root . '/config/.env');
    } catch (RuntimeException) {
        $problem = 'Thiếu file config/.env. Hãy sao chép từ config/.env.example.';
    }
}

if ($problem !== null) {
    http_response_code(500);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý thực tập</title>
</head>
<body>
    <h1>Quản lý thực tập</h1>
    <p><?= htmlspecialchars($problem ?? 'Cài đặt thành công.', ENT_QUOTES, 'UTF-8') ?></p>
</body>
</html>
