<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;
use App\Services\CompanyService;

final class CompanyController
{
    /** Only the page. companies.js reads and changes the data through /api/companies, without a reload. */
    public function index(Request $request): Response
    {
        return Response::view('master/companies', [
            'title' => 'Doanh nghiệp',
            'scripts' => ['/assets/js/modules/companies.js'],
        ]);
    }

    /** One company with its supervisor accounts. The quota panel of M2 also belongs on this page. */
    public function show(Request $request, int $id): Response
    {
        $company = (new CompanyService())->get($id);

        return Response::view('master/company', ['title' => $company['company_name'], 'company' => $company]);
    }
}
