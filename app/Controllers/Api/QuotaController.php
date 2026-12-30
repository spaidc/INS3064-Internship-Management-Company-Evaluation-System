<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\QuotaService;

/** A quota has no ID of its own; its address is /api/quotas/{companyId}/{semesterId}. */
final class QuotaController
{
    public function index(Request $request): Response
    {
        $query = [];
        foreach (['company_id', 'semester_id', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new QuotaService())->search($query));
    }

    public function show(Request $request, int $companyId, int $semesterId): Response
    {
        return Response::ok((new QuotaService())->get($companyId, $semesterId));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new QuotaService())->create($request->input()), 'Đã tạo chỉ tiêu.', 201);
    }

    public function update(Request $request, int $companyId, int $semesterId): Response
    {
        return Response::ok(
            (new QuotaService())->update($companyId, $semesterId, $request->input()),
            'Đã lưu chỉ tiêu.'
        );
    }

    public function destroy(Request $request, int $companyId, int $semesterId): Response
    {
        (new QuotaService())->delete($companyId, $semesterId);

        return Response::ok(null, 'Đã xóa chỉ tiêu.');
    }
}
