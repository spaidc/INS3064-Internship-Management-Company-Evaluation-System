<?php

use App\Core\Url;
use App\Core\View;

?>
<h1>Đăng nhập</h1>
<p class="auth-lead">Dùng email do nhà trường hoặc doanh nghiệp cấp.</p>

<form class="auth-form" method="post" novalidate
      data-form="login"
      data-api="<?= View::e(Url::to('/api/auth/login')) ?>"
      data-next="<?= View::e(Url::to('/')) ?>"
      data-login="<?= View::e(Url::to('/login')) ?>">
    <p class="auth-alert" role="alert" hidden></p>

    <div class="auth-field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="255" autocomplete="username"
               aria-describedby="email-error" required autofocus>
        <p class="auth-error" id="email-error" hidden></p>
    </div>
    <?= View::render('auth/password-field', [
        'name' => 'password', 'label' => 'Mật khẩu', 'autocomplete' => 'current-password',
    ]) ?>

    <button class="auth-submit" type="submit" data-busy="Đang đăng nhập...">Đăng nhập</button>
</form>

<p class="auth-note">Quên mật khẩu? Hãy nhờ quản trị viên cấp lại mật khẩu tạm.</p>
