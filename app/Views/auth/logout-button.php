<?php

use App\Core\Url;
use App\Core\View;

// Needs auth.js and the csrf-token meta tag on the page.
?>
<button type="button" class="auth-link"
        data-logout="<?= View::e(Url::to('/api/auth/logout')) ?>"
        data-login="<?= View::e(Url::to('/login')) ?>">Đăng xuất</button>
