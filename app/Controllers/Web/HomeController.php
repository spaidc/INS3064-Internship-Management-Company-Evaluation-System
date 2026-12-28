<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;

final class HomeController
{
    /** Shows that the installation works, until the login page (M1-04) and the dashboard exist. */
    public function index(Request $request): Response
    {
        return Response::view('home', layout: null);
    }
}
