<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\SemesterService;

/** REST endpoints for internship semesters (FR-04, FR-20, BR-11). */
final class SemesterController
{
    private const FILTERS = ['q', 'status', 'page', 'per_page'];

    public function index(Request $request): Response
    {
        $query = [];
        foreach (self::FILTERS as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new SemesterService())->search(self::user(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new SemesterService())->get(self::user(), $id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new SemesterService())->create($request->input()), 'Đã tạo kỳ thực tập.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new SemesterService())->update($id, $request->input()), 'Đã lưu kỳ thực tập.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new SemesterService())->delete($id);

        return Response::ok(null, 'Đã xóa kỳ thực tập.');
    }

    public function activeAssignments(Request $request, int $id): Response
    {
        return Response::ok((new SemesterService())->activeAssignments($id));
    }

    private static function user(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
