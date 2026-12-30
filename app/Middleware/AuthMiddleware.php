<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Exceptions\RedirectException;
use App\Core\Request;
use App\Core\Route;
use App\Core\Router;

/** Layer 1 of BR-12: is someone logged in, and may the account be used? */
final class AuthMiddleware implements Middleware
{
    public function check(Request $request, Route $route): void
    {
        if ($route->roles === Router::PUBLIC) {
            return;
        }

        $user = Auth::user();
        if ($user === null) {
            throw new RedirectException(401, 'Vui lòng đăng nhập để tiếp tục.', '/login');
        }
        if ($user->mustChangePassword && $route->roles !== Router::OWN_ACCOUNT) {
            throw new RedirectException(
                403,
                'Bạn cần đổi mật khẩu trước khi tiếp tục.',
                '/change-password',
                ['must_change_password' => 'REQUIRED']
            );
        }
    }
}
