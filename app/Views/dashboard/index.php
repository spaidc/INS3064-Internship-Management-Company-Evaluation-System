<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;
use App\Models\User;

// Role-aware dashboard shell (M4-09). Live metrics are hydrated in M4-13 (FR-25).
$currentUser = $user ?? Auth::user();
if ($currentUser === null) {
    return;
}

$roleMeta = match ($currentUser->role) {
    User::ADMIN => [
        'partial' => 'dashboard/admin',
        'subtitle' => 'Quản trị viên · Điều phối sinh viên, duyệt đơn và theo dõi rủi ro tuân thủ.',
    ],
    User::STUDENT => [
        'partial' => 'dashboard/student',
        'subtitle' => 'Sinh viên · Theo dõi hồ sơ đăng ký, nhật ký tuần và kết quả cuối kỳ.',
    ],
    User::LECTURER => [
        'partial' => 'dashboard/lecturer',
        'subtitle' => 'Giảng viên · Phản hồi nhật ký tuần và chấm điểm sinh viên phụ trách.',
    ],
    User::COMPANY_SUPERVISOR => [
        'partial' => 'dashboard/company',
        'subtitle' => 'Người hướng dẫn DN · Quản lý thực tập sinh tại công ty và hoàn thành phiếu đánh giá.',
    ],
    default => [
        'partial' => 'dashboard/student',
        'subtitle' => 'Hệ thống quản lý thực tập và đánh giá doanh nghiệp.',
    ],
};
?>
<div id="dashboard-page" class="dash-page" data-role="<?= View::e($currentUser->role) ?>">
    <div class="dash-header">
        <div>
            <h1>Xin chào, <?= View::e($currentUser->fullName) ?></h1>
            <p><?= View::e($roleMeta['subtitle']) ?></p>
        </div>
        <div class="dash-header-controls">
            <label class="visually-hidden" for="dashboard-semester-select">Chọn kỳ thực tập</label>
            <select id="dashboard-semester-select" class="dash-semester-select" aria-label="Chọn kỳ thực tập">
                <option value="">Đang tải kỳ thực tập...</option>
            </select>
        </div>
    </div>

    <div id="dashboard-notice" role="status"></div>

    <?= View::render($roleMeta['partial'], ['user' => $currentUser]) ?>
</div>
