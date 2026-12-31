<?php

declare(strict_types=1);

use App\Core\View;

/**
 * Neutral Halo-Dot status badge partial (spec 9.3 & 5.3).
 *
 * Usage:
 *   <?= View::render('layouts/status-badge', ['status' => 'APPROVED']) ?>
 *   <?= View::render('layouts/status-badge', ['status' => 'OPEN', 'frosted' => true]) ?>
 *
 * @var string $status
 * @var string|null $label
 * @var bool|null $frosted
 */
$code = strtoupper(trim((string) ($status ?? '')));

$map = [
    // Gray: draft / closed / inactive
    'DRAFT' => ['is-draft', 'Bản nháp'],
    'CLOSED' => ['is-draft', 'Đã đóng'],
    'WITHDRAWN' => ['is-draft', 'Đã rút'],
    'CANCELLED' => ['is-draft', 'Đã hủy'],
    'INACTIVE' => ['is-draft', 'Ngừng hoạt động'],
    'TODO' => ['is-draft', 'Chưa làm'],

    // Yellow: pending / submitted / in progress
    'PENDING' => ['is-pending', 'Chờ duyệt'],
    'SUBMITTED' => ['is-pending', 'Đã nộp'],
    'IN_PROGRESS' => ['is-pending', 'Đang làm'],
    'CALCULATED' => ['is-pending', 'Đã tính'],

    // Orange: needs revision / info / incomplete
    'NEEDS_REVISION' => ['is-revision', 'Cần chỉnh sửa'],
    'NEEDS_INFO' => ['is-revision', 'Cần bổ sung'],
    'INCOMPLETE' => ['is-revision', 'Chưa hoàn thành'],

    // Green: approved / passed / active / open / done
    'APPROVED' => ['is-open', 'Đã duyệt'],
    'PASSED' => ['is-open', 'Đạt'],
    'ACTIVE' => ['is-open', 'Đang hoạt động'],
    'OPEN' => ['is-open', 'Đang mở'],
    'COMPLETED' => ['is-open', 'Hoàn thành'],
    'DONE' => ['is-open', 'Hoàn thành'],
    'PUBLISHED' => ['is-open', 'Đã công bố'],

    // Red: rejected / failed / locked / risk / full
    'REJECTED' => ['is-risk', 'Từ chối'],
    'FAILED' => ['is-risk', 'Không đạt'],
    'LOCKED' => ['is-risk', 'Bị khóa'],
    'AT_RISK' => ['is-risk', 'Có nguy cơ'],
    'OVERDUE' => ['is-risk', 'Quá hạn'],
    'FULL' => ['is-risk', 'Hết chỗ'],
];

[$variant, $defaultLabel] = $map[$code] ?? ['is-draft', $code !== '' ? $code : 'Không rõ'];
$text = isset($label) && $label !== '' ? (string) $label : $defaultLabel;
$isFrosted = !empty($frosted);
?>
<span class="status-badge <?= View::e($variant) ?><?= $isFrosted ? ' is-frosted' : '' ?>"
      data-status="<?= View::e($code) ?>"
      title="<?= View::e($code) ?>">
    <span class="s-dot" aria-hidden="true"></span><?= View::e($text) ?>
</span>
