<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/** Each action starts a new session with a new CSRF token, so the page must be loaded again afterwards. */
final class AuthController
{
    public function login(Request $request): Response
    {
        $user = (new AuthService())->login($request->input());

        return Response::ok([
            'full_name' => $user->fullName,
            'role' => $user->role,
            'must_change_password' => $user->mustChangePassword,
        ]);
    }

    public function logout(Request $request): Response
    {
        Auth::logout();

        return Response::ok(null, 'Đã đăng xuất.');
    }

    public function changePassword(Request $request): Response
    {
        (new AuthService())->changePassword(Auth::user(), $request->input());

        return Response::ok(null, 'Đã đổi mật khẩu.');
    }
}
