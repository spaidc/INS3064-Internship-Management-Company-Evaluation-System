<?php

use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
    <title><?= View::e($title) ?> | Quản lý thực tập</title>
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/css/auth.css')) ?>">
    <script src="<?= View::e(Url::to('/assets/js/modules/auth.js')) ?>" defer></script>
</head>
<body class="auth-page">
    <aside class="auth-showcase">
        <img class="auth-photo" src="<?= View::e(Url::to('/assets/images/login-cinema.jpg')) ?>" alt="">
        <div class="auth-brand">
            <span class="auth-brand-mark" aria-hidden="true">IS</span>
            <span>
                Cổng Quản lý Thực tập
                <small>INS3064 · Nhóm 10 · 2026–2027</small>
            </span>
        </div>
        <div class="auth-intro">
            <p class="auth-eyebrow">Kết nối Sinh viên · Giảng viên · Doanh nghiệp</p>
            <p class="auth-slogan">Một không gian tập trung cho toàn bộ kỳ thực tập.</p>
        </div>
    </aside>
    <main class="auth-main">
        <section class="auth-card">
            <?= $content ?>
        </section>
    </main>
</body>
</html>
