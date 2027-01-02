<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class UserController
{
    /** Only the page. users.js reads and changes the data through /api/users, without a reload. */
    public function index(Request $request): Response
    {
        return Response::view('master/users', [
            'title' => 'Tài khoản',
            'ownId' => Auth::user()->id,
            'scripts' => ['/assets/js/modules/temporary-password.js', '/assets/js/modules/users.js'],
        ]);
    }
}
