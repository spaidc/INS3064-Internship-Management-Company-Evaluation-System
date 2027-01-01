<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\NotificationService;

/**
 * In-app notifications API (FR-19, BR-12).
 * Route -> controller -> NotificationService -> NotificationRepository.
 */
final class NotificationController
{
    public function index(Request $request): Response
    {
        $user = self::requireUser();
        $query = [];
        foreach (['q', 'is_read', 'type', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new NotificationService())->search($user, $query));
    }

    public function unreadCount(Request $request): Response
    {
        return Response::ok((new NotificationService())->unreadCount(self::requireUser()));
    }

    public function read(Request $request, int $id): Response
    {
        $data = (new NotificationService())->markRead(self::requireUser(), $id);

        return Response::ok($data, 'Đã đánh dấu thông báo là đã đọc.');
    }

    public function readAll(Request $request): Response
    {
        $data = (new NotificationService())->markAllRead(self::requireUser());

        return Response::ok($data, 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function destroy(Request $request, int $id): Response
    {
        $data = (new NotificationService())->delete(self::requireUser(), $id);

        return Response::ok($data, 'Đã xóa thông báo.');
    }

    private static function requireUser(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
