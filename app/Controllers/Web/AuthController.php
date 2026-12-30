<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class AuthController
{
    /** These pages have no menu, so they use their own frame instead of the main layout. */
    private const LAYOUT = 'auth/layout';

    public function login(Request $request): Response
    {
        if (Auth::user() !== null) {
            return Response::redirect('/');
        }

        return Response::view('auth/login', ['title' => 'Đăng nhập'], self::LAYOUT);
    }

    public function changePassword(Request $request): Response
    {
        return Response::view(
            'auth/change-password',
            ['title' => 'Đổi mật khẩu', 'user' => Auth::user()],
            self::LAYOUT
        );
    }
}
