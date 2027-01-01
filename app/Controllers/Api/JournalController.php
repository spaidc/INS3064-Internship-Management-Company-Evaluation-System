<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\JournalService;

/**
 * REST API for weekly journals & timeline (M3-07: FR-16, BR-06, BR-07, BR-12, BR-23).
 * Route -> controller -> JournalService -> JournalRepository.
 */
final class JournalController
{
    public function assignments(Request $request): Response
    {
        $query = [];
        foreach (['q', 'semester_id', 'status'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new JournalService())->listAssignments(self::requireUser(), $query));
    }

    public function timeline(Request $request, int $assignmentId): Response
    {
        return Response::ok((new JournalService())->timeline(self::requireUser(), $assignmentId));
    }

    public function index(Request $request): Response
    {
        $query = [];
        foreach (['assignment_id', 'semester_id', 'status', 'q', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new JournalService())->search(self::requireUser(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new JournalService())->get(self::requireUser(), $id));
    }

    public function store(Request $request): Response
    {
        return Response::ok(
            (new JournalService())->createDraft(self::requireUser(), $request->input()),
            'Đã lưu bản nháp nhật ký tuần.',
            201
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok(
            (new JournalService())->update(self::requireUser(), $id, $request->input()),
            'Đã cập nhật nhật ký tuần.'
        );
    }

    public function destroy(Request $request, int $id): Response
    {
        (new JournalService())->deleteDraft(self::requireUser(), $id);

        return Response::ok(null, 'Đã xóa bản nháp nhật ký tuần.');
    }

    public function submit(Request $request, int $id): Response
    {
        return Response::ok(
            (new JournalService())->submit(self::requireUser(), $id, $request->input()),
            'Đã nộp nhật ký tuần thành công.'
        );
    }

    private static function requireUser(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
