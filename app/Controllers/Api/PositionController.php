<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\PositionService;

final class PositionController
{
    private const FILTERS = [
        'q', 'program_id', 'company_id', 'semester_id', 'status', 'work_mode', 'available', 'page', 'per_page',
    ];

    public function index(Request $request): Response
    {
        $query = [];
        foreach (self::FILTERS as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new PositionService())->search(self::user(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new PositionService())->get(self::user(), $id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new PositionService())->create($request->input()), 'Đã tạo vị trí thực tập.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new PositionService())->update($id, $request->input()), 'Đã lưu vị trí thực tập.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new PositionService())->delete($id);

        return Response::ok(null, 'Đã xóa vị trí thực tập.');
    }

    private static function user(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
