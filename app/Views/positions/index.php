<?php

declare(strict_types=1);

use App\Core\Url;
use App\Core\View;

/**
 * Position search and list screen (M2-05, FR-06, FR-07, FR-26).
 *
 * The table is built by modules/positions.js with the shared DataTable, which
 * reads from GET /api/positions. The API decides what each role may see, so an
 * admin gets every position and a student only the open ones.
 *
 * @var bool $isAdmin
 */
?>
<header class="app-page-header">
    <div>
        <h1>Vị trí thực tập</h1>
        <p><?= $isAdmin
            ? 'Tất cả vị trí thực tập, gồm cả bản nháp và đã đóng.'
            : 'Các vị trí đang mở trong kỳ thực tập hiện tại.' ?></p>
    </div>
</header>

<section class="app-card p-3 p-md-4">
    <div id="positions-table"
         data-endpoint="<?= View::e(Url::to('/api/positions')) ?>"
         data-detail-base="<?= View::e(Url::to('/positions')) ?>"
         data-is-admin="<?= $isAdmin ? '1' : '0' ?>"></div>
</section>
