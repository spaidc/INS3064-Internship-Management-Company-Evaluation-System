<?php

use App\Core\Url;
use App\Core\View;

?>
<h1>Đổi mật khẩu</h1>
<p class="auth-lead">Tài khoản: <strong><?= View::e($user->email) ?></strong></p>
<?php if ($user->mustChangePassword): ?>
    <p class="auth-info">Bạn đang dùng mật khẩu tạm. Hãy đặt mật khẩu mới để bắt đầu sử dụng hệ thống.</p>
<?php endif ?>

<form class="auth-form" method="post" novalidate
      data-form="change-password"
      data-api="<?= View::e(Url::to('/api/auth/change-password')) ?>"
      data-next="<?= View::e(Url::to('/')) ?>"
      data-login="<?= View::e(Url::to('/login')) ?>">
    <p class="auth-alert" role="alert" hidden></p>

    <?php // Lets a password manager save the new password for the right account. ?>
    <input type="text" name="username" value="<?= View::e($user->email) ?>" autocomplete="username" hidden>
    <?= View::render('auth/password-field', [
        'name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'autocomplete' => 'current-password',
    ]) ?>
    <?= View::render('auth/password-field', [
        'name' => 'new_password', 'label' => 'Mật khẩu mới', 'autocomplete' => 'new-password',
        'hint' => 'Ít nhất 8 ký tự, khác mật khẩu hiện tại.',
    ]) ?>
    <?= View::render('auth/password-field', [
        'name' => 'new_password_confirmation', 'label' => 'Nhập lại mật khẩu mới', 'autocomplete' => 'new-password',
    ]) ?>

    <button class="auth-submit" type="submit" data-busy="Đang lưu...">Đổi mật khẩu</button>
</form>

<p class="auth-links">
    <?php if (!$user->mustChangePassword): ?>
        <a href="<?= View::e(Url::to('/')) ?>">Quay lại</a>
    <?php endif ?>
    <?= View::render('auth/logout-button') ?>
</p>
