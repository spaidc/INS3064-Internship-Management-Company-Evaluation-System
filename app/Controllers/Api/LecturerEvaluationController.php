<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\EvaluationService;

/** REST API for lecturer evaluations (FR-22, FR-23, BR-08, BR-09). */
final class LecturerEvaluationController
{
    private const FILTERS = ['q', 'semester_id', 'status', 'page', 'per_page'];

    public function index(Request $request): Response
    {
        $query = [];
        foreach (self::FILTERS as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new EvaluationService())->search('lecturer', self::user(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new EvaluationService())->get('lecturer', self::user(), $id));
    }

    public function store(Request $request): Response
    {
        return Response::ok(
            (new EvaluationService())->createDraft('lecturer', self::user(), $request->input()),
            'Đã lưu nháp phiếu đánh giá giảng viên.',
            201
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->updateDraft('lecturer', self::user(), $id, $request->input()),
            'Đã cập nhật nháp phiếu đánh giá.'
        );
    }

    public function destroy(Request $request, int $id): Response
    {
        (new EvaluationService())->deleteDraft('lecturer', self::user(), $id);

        return Response::ok(null, 'Đã xóa bản nháp phiếu đánh giá.');
    }

    public function submit(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->submit('lecturer', self::user(), $id, $request->input()),
            'Đã gửi phiếu đánh giá giảng viên.'
        );
    }

    public function reopen(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->reopen('lecturer', self::user(), $id),
            'Đã mở lại phiếu đánh giá giảng viên để chỉnh sửa.'
        );
    }

    private static function user(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
