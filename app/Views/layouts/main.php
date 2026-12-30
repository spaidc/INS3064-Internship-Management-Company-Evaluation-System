<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Url;
use App\Core\View;
use App\Models\User;

/**
 * Default application layout used by Response::view().
 *
 * Prints the CSRF token in <meta name="csrf-token"> so api.js can send it back
 * in the X-CSRF-Token header for every non-GET request. Every link and local
 * asset URL is built with Url::to() so subfolder deploys work (/internship).
 *
 * @var string $content
 * @var string|null $title
 * @var User|null $user
 * @var array<int, string>|null $styles
 * @var array<int, string>|null $scripts
 */
$currentUser = $user ?? Auth::user();
$roleLabels = [
    User::ADMIN => 'Quản trị viên',
    User::STUDENT => 'Sinh viên',
    User::LECTURER => 'Giảng viên',
    User::COMPANY_SUPERVISOR => 'Người hướng dẫn DN',
];
$menuFactory = require __DIR__ . '/menu.php';
$menuGroups = $currentUser !== null ? $menuFactory($currentUser->role) : [];

$requestPath = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0]);
$basePath = Url::base();
if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
    $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
}
$currentPath = '/' . ltrim($requestPath, '/');
if ($currentPath !== '/') {
    $currentPath = rtrim($currentPath, '/');
}

$pageTitle = isset($title) && $title !== '' ? $title . ' | Quản lý thực tập' : 'Quản lý thực tập';
$initials = 'TT';
if ($currentUser !== null && trim($currentUser->fullName) !== '') {
    $parts = preg_split('/\s+/u', trim($currentUser->fullName)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1, 'UTF-8');
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1, 'UTF-8') : '';
    $initials = mb_strtoupper($first . $last, 'UTF-8') ?: 'TT';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
    <meta name="app-base" content="<?= View::e($basePath) ?>">
    <title><?= View::e($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Url::to('/assets/css/app.css')) ?>">
    <?php foreach (($styles ?? []) as $stylePath): ?>
        <link rel="stylesheet" href="<?= View::e(Url::to($stylePath)) ?>">
    <?php endforeach ?>

    <script>
        window.APP_BASE_URL = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <script src="<?= View::e(Url::to('/assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
    <script src="<?= View::e(Url::to('/assets/js/api.js')) ?>" defer></script>
    <script src="<?= View::e(Url::to('/assets/js/form-helper.js')) ?>" defer></script>
    <script src="<?= View::e(Url::to('/assets/js/data-table.js')) ?>" defer></script>
    <script src="<?= View::e(Url::to('/assets/js/layout.js')) ?>" defer></script>
    <?php foreach (($scripts ?? []) as $scriptPath): ?>
        <script src="<?= View::e(Url::to($scriptPath)) ?>" defer></script>
    <?php endforeach ?>
</head>
<body class="app-body">
    <a class="skip-link" href="#main-content">Chuyển tới nội dung chính</a>

    <header class="app-topbar">
        <div class="app-topbar-left">
            <button type="button"
                    id="sidebar-toggle"
                    class="app-icon-btn"
                    aria-label="Đóng hoặc mở menu điều hướng"
                    aria-controls="app-sidebar"
                    aria-expanded="true">
                <i class="bi bi-layout-sidebar" aria-hidden="true"></i>
            </button>
            <a class="app-brand" href="<?= View::e(Url::to('/')) ?>">
                <span class="app-brand-mark" aria-hidden="true">IS</span>
                <span>Quản lý thực tập</span>
            </a>
        </div>

        <div class="app-topbar-right">
            <?php if ($currentUser !== null): ?>
                <a id="notification-bell"
                   class="app-icon-btn"
                   href="<?= View::e(Url::to('/notifications')) ?>"
                   aria-label="Thông báo">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <span id="notification-unread-count" class="app-bell-badge" hidden>0</span>
                </a>

                <div class="dropdown">
                    <button type="button"
                            class="app-user-btn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Tài khoản người dùng">
                        <span class="app-avatar" aria-hidden="true"><?= View::e($initials) ?></span>
                        <span class="app-user-meta">
                            <strong><?= View::e($currentUser->fullName) ?></strong>
                            <span><?= View::e($roleLabels[$currentUser->role] ?? $currentUser->role) ?></span>
                        </span>
                        <i class="bi bi-chevron-down text-muted" style="font-size: 0.7rem;" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end app-dropdown-menu">
                        <li class="px-2 py-1 border-bottom mb-1">
                            <div class="fw-semibold text-truncate" style="max-width: 190px;"><?= View::e($currentUser->fullName) ?></div>
                            <div class="text-muted text-truncate" style="max-width: 190px; font-size: 11px;"><?= View::e($currentUser->email) ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= View::e(Url::to('/change-password')) ?>">
                                <i class="bi bi-key" aria-hidden="true"></i>
                                Đổi mật khẩu
                            </a>
                        </li>
                        <li>
                            <button type="button"
                                    class="dropdown-item is-danger"
                                    data-app-logout="<?= View::e(Url::to('/api/auth/logout')) ?>"
                                    data-login="<?= View::e(Url::to('/login')) ?>">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                Đăng xuất
                            </button>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="btn-pill-outline" href="<?= View::e(Url::to('/login')) ?>">Đăng nhập</a>
            <?php endif ?>
        </div>
    </header>

    <div class="app-shell">
        <div id="app-backdrop" class="app-backdrop" aria-hidden="true"></div>

        <aside id="app-sidebar" class="app-sidebar" aria-label="Điều hướng chính">
            <?php foreach ($menuGroups as $group): ?>
                <nav class="app-nav-group" aria-label="<?= View::e($group['label']) ?>">
                    <div class="app-nav-label"><?= View::e($group['label']) ?></div>
                    <?php foreach ($group['items'] as $item): ?>
                        <?php
                        $itemPath = $item['path'];
                        $isActive = $itemPath === '/'
                            ? $currentPath === '/'
                            : ($currentPath === $itemPath || str_starts_with($currentPath, $itemPath . '/'));
                        ?>
                        <a href="<?= View::e(Url::to($itemPath)) ?>"
                           class="app-nav-link<?= $isActive ? ' is-active' : '' ?>"
                           title="<?= View::e($item['label']) ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i class="bi <?= View::e($item['icon']) ?>" aria-hidden="true"></i>
                            <span class="app-nav-text"><?= View::e($item['label']) ?></span>
                        </a>
                    <?php endforeach ?>
                </nav>
            <?php endforeach ?>
        </aside>

        <main id="main-content" class="app-main" tabindex="-1">
            <?= $content ?>
        </main>
    </div>
</body>
</html>
