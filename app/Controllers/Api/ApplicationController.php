<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\ApplicationService;

/** Registering for internship positions (FR-08, FR-09, FR-12, FR-32). */
final class ApplicationController
{
    public function index(Request $request): Response
    {
        $query = [
            'semester_id' => $request->query('semester_id'),
            'status' => $request->query('status'),
            'page' => $request->query('page'),
            'per_page' => $request->query('per_page'),
        ];

        return Response::ok((new ApplicationService())->search(self::user(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new ApplicationService())->get(self::user(), $id));
    }

    /** A student registers for themselves; the school registers on a student's behalf (FR-32). */
    public function store(Request $request): Response
    {
        $user = self::user();
        $service = new ApplicationService();
        $application = $user->role === User::ADMIN
            ? $service->register($user, $request->input())
            : $service->submit($user, $request->input());

        return Response::ok($application, 'Đã gửi đơn đăng ký.', 201);
    }

    private static function user(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
