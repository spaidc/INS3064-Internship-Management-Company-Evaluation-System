<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class HomeController
{
    /** Shows who is logged in, until the dashboard (M4-09) takes this place. */
    public function index(Request $request): Response
    {
        return Response::view('home', ['title' => 'Trang chủ', 'user' => Auth::user()], 'auth/layout');
    }
}
