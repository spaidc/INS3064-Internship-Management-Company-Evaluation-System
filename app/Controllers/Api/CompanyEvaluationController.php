<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\EvaluationService;

/** REST API for company supervisor evaluations (FR-21, FR-23, BR-08, BR-09). */
final class CompanyEvaluationController
{
    private const FILTERS = ['q', 'semester_id', 'status', 'page', 'per_page'];

    public function index(Request $request): Response
    {
        $query = [];
        foreach (self::FILTERS as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new EvaluationService())->search('company', self::user(), $query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new EvaluationService())->get('company', self::user(), $id));
    }

    public function store(Request $request): Response
    {
        return Response::ok(
            (new EvaluationService())->createDraft('company', self::user(), $request->input()),
            'Đã lưu nháp phiếu đánh giá doanh nghiệp.',
            201
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->updateDraft('company', self::user(), $id, $request->input()),
            'Đã cập nhật nháp phiếu đánh giá.'
        );
    }

    public function destroy(Request $request, int $id): Response
    {
        (new EvaluationService())->deleteDraft('company', self::user(), $id);

        return Response::ok(null, 'Đã xóa bản nháp phiếu đánh giá.');
    }

    public function submit(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->submit('company', self::user(), $id, $request->input()),
            'Đã gửi phiếu đánh giá doanh nghiệp.'
        );
    }

    public function reopen(Request $request, int $id): Response
    {
        return Response::ok(
            (new EvaluationService())->reopen('company', self::user(), $id),
            'Đã mở lại phiếu đánh giá doanh nghiệp để chỉnh sửa.'
        );
    }

    private static function user(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }
}
