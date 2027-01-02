<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/** Role-aware dashboard frame (M4-09; live numbers populated in M4-13, FR-25). */
final class DashboardController
{
    public function index(Request $request): Response
    {
        return Response::view('dashboard/index', [
            'title' => 'Tổng quan',
            'user' => Auth::user(),
            'scripts' => ['/assets/js/modules/dashboard.js'],
        ]);
    }
}
