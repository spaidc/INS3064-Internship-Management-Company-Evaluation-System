<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\ProgramService;

/**
 * Academic programs (FR-28), the example for every other list with a form:
 * route (who may do it) -> controller (request and response) -> service (rules) -> repository (SQL).
 */
final class ProgramController
{
    public function index(Request $request): Response
    {
        $user = Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
        $query = [];
        foreach (['q', 'is_active', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new ProgramService())->search($user, $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new ProgramService())->get($id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new ProgramService())->create($request->input()), 'Đã tạo ngành học.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new ProgramService())->update($id, $request->input()), 'Đã lưu ngành học.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new ProgramService())->delete($id);

        return Response::ok(null, 'Đã xóa ngành học.');
    }
}
