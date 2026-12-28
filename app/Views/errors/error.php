<?php

use App\Core\Url;
use App\Core\View;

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
    <p><?= View::e($message) ?></p>
    <p><a href="<?= View::e(Url::to('/')) ?>">Về trang chủ</a></p>
</body>
</html>
