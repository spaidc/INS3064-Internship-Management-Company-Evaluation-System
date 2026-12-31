<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

/**
 * Position detail screen (M2-05, FR-07).
 *
 * modules/positions.js loads GET /api/positions/{id} and fills the card without
 * a page reload. The API returns 403/404 for a position the current role may not
 * see, which the module turns into a friendly message.
 *
 * @var int  $positionId
 * @var bool $isAdmin
 */
?>
<header class="app-page-header">
    <div>
        <h1>Chi tiết vị trí thực tập</h1>
        <p><a href="<?= View::e(Url::to('/positions')) ?>">&larr; Danh sách vị trí</a></p>
    </div>
</header>

<section class="app-card p-3 p-md-4">
    <div id="position-detail"
         data-endpoint="<?= View::e(Url::to('/api/positions/' . $positionId)) ?>"
         data-is-admin="<?= $isAdmin ? '1' : '0' ?>">
        <p class="text-muted mb-0">Đang tải dữ liệu…</p>
    </div>
</section>
