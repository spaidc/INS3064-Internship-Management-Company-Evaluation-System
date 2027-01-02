<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\StudentService;

/** Students (FR-03). Every route is for Admin only. */
final class StudentController
{
    public function index(Request $request): Response
    {
        $query = [];
        foreach (['q', 'program_id', 'internship_eligible', 'status', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new StudentService())->search($query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new StudentService())->get($id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new StudentService())->create($request->input()), 'Đã tạo sinh viên.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new StudentService())->update($id, $request->input()), 'Đã lưu sinh viên.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new StudentService())->delete($id);

        return Response::ok(null, 'Đã xóa sinh viên.');
    }
}
