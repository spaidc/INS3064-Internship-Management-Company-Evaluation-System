<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class HomeController
{
    /** Renders the role-specific dashboard frame (M4-09). */
    public function index(Request $request): Response
    {
        return (new DashboardController())->index($request);
    }
}
