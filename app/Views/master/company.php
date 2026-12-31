<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

/**
 * One company (FR-05).
 *
 * @var array<string, mixed> $company from CompanyService::get()
 */
$rows = [
    'Mã số thuế' => $company['tax_code'],
    'Lĩnh vực' => $company['industry'],
    'Email liên hệ' => $company['contact_email'],
    'Số điện thoại' => $company['contact_phone'],
    'Địa chỉ' => $company['address'],
];
?>
<div class="app-page-header">
    <div>
        <h1><?= View::e($company['company_name']) ?></h1>
        <p><a href="<?= View::e(Url::to('/companies')) ?>">&larr; Danh sách doanh nghiệp</a></p>
    </div>
    <?= View::render('layouts/status-badge', [
        'status' => $company['status'],
        'label' => $company['status'] === 'ACTIVE' ? 'Đang hợp tác' : 'Ngừng hợp tác',
    ]) ?>
</div>

<section class="app-card p-3 p-md-4 mb-4">
    <h2 class="fs-6 fw-semibold mb-3">Thông tin công ty</h2>
    <dl class="row mb-0 text-break">
        <?php foreach ($rows as $label => $value) : ?>
            <dt class="col-sm-3 fw-medium"><?= View::e($label) ?></dt>
            <dd class="col-sm-9"><?= View::e($value ?? '—') ?></dd>
        <?php endforeach; ?>
        <dt class="col-sm-3 fw-medium">Website</dt>
        <dd class="col-sm-9">
            <?php // An address that did not come through the form could be "javascript:", so only http(s) is a link. ?>
            <?php if (preg_match('#^https?://#i', (string) $company['website']) === 1) : ?>
                <a href="<?= View::e($company['website']) ?>" target="_blank" rel="noopener noreferrer"><?= View::e($company['website']) ?></a>
            <?php else : ?>
                <?= View::e($company['website'] ?? '—') ?>
            <?php endif; ?>
        </dd>
        <dt class="col-sm-3 fw-medium">Mô tả</dt>
        <dd class="col-sm-9 mb-0"><?= nl2br(View::e($company['description'] ?? '—')) ?></dd>
    </dl>
</section>

<section class="app-card p-3 p-md-4">
    <h2 class="fs-6 fw-semibold mb-3">Người hướng dẫn của công ty</h2>
    <?php if ($company['supervisors'] === []) : ?>
        <p class="text-muted mb-0">Chưa có tài khoản người hướng dẫn.</p>
    <?php else : ?>
        <ul class="list-unstyled mb-0 d-grid gap-3 text-break">
            <?php foreach ($company['supervisors'] as $supervisor) : ?>
                <li class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold"><?= View::e($supervisor['full_name']) ?></div>
                        <div class="text-muted small">
                            <?= View::e(implode(' · ', array_filter([$supervisor['email'], $supervisor['phone']]))) ?>
                        </div>
                    </div>
                    <?= View::render('layouts/status-badge', ['status' => $supervisor['account_status']]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
