<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;

final class NotificationController
{
    /** Renders the notifications inbox page; notifications.js talks to /api/notifications via fetch. */
    public function index(Request $request): Response
    {
        return Response::view('notifications/index', [
            'title' => 'Thông báo',
            'scripts' => [
                '/assets/js/modules/notification-bell.js',
                '/assets/js/modules/notifications.js',
            ],
        ]);
    }
}
