<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\UserService;

/** Accounts (FR-27). Every route is for Admin only. */
final class UserController
{
    public function index(Request $request): Response
    {
        $query = [];
        foreach (['q', 'role', 'status', 'company_id', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new UserService())->search($query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new UserService())->get($id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new UserService())->create($request->input()), 'Đã tạo tài khoản.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new UserService())->update(Auth::user(), $id, $request->input()), 'Đã lưu tài khoản.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new UserService())->delete(Auth::user(), $id);

        return Response::ok(null, 'Đã xóa tài khoản.');
    }

    public function resetPassword(Request $request, int $id): Response
    {
        $password = (new UserService())->resetPassword(Auth::user(), $id);

        return Response::ok(['temporary_password' => $password], 'Đã đặt lại mật khẩu.');
    }
}
