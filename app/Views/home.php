<?php

use App\Core\Url;
use App\Core\View;
use App\Models\User;

$roles = [
    User::ADMIN => 'Quản trị viên',
    User::STUDENT => 'Sinh viên',
    User::LECTURER => 'Giảng viên',
    User::COMPANY_SUPERVISOR => 'Người hướng dẫn tại doanh nghiệp',
];
?>
<h1>Xin chào, <?= View::e($user->fullName) ?></h1>
<p class="auth-lead">Vai trò: <strong><?= View::e($roles[$user->role]) ?></strong></p>
<p class="auth-info">Trang tổng quan đang được xây dựng.</p>
<p class="auth-links">
    <a href="<?= View::e(Url::to('/change-password')) ?>">Đổi mật khẩu</a>
    <?= View::render('auth/logout-button') ?>
</p>
