<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\CompanyService;

/** Companies (FR-05). Every route is for Admin only; the others see a company through its positions. */
final class CompanyController
{
    public function index(Request $request): Response
    {
        $query = [];
        foreach (['q', 'status', 'page', 'per_page'] as $name) {
            $query[$name] = $request->query($name);
        }

        return Response::ok((new CompanyService())->search($query));
    }

    public function show(Request $request, int $id): Response
    {
        return Response::ok((new CompanyService())->get($id));
    }

    public function store(Request $request): Response
    {
        return Response::ok((new CompanyService())->create($request->input()), 'Đã tạo công ty.', 201);
    }

    public function update(Request $request, int $id): Response
    {
        return Response::ok((new CompanyService())->update($id, $request->input()), 'Đã lưu công ty.');
    }

    public function destroy(Request $request, int $id): Response
    {
        (new CompanyService())->delete($id);

        return Response::ok(null, 'Đã xóa công ty.');
    }
}
