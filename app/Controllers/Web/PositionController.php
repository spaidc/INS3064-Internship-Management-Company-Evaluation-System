<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

/**
 * Position pages (M2-05, FR-06, FR-07).
 *
 * The data comes from the positions API (M2-04); these pages only render the
 * frame and let the browser module (modules/positions.js) fill it in without a
 * page reload. The API itself enforces that a student sees only open positions
 * in an active semester, so both roles can share the same screens.
 */
final class PositionController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $isAdmin = $user !== null && $user->role === User::ADMIN;

        return Response::view('positions/index', [
            'title' => 'Vị trí thực tập',
            'user' => $user,
            'isAdmin' => $isAdmin,
            'scripts' => $isAdmin
                ? ['/assets/js/modules/position-form.js', '/assets/js/modules/positions.js']
                : ['/assets/js/modules/positions.js'],
        ], 'layouts/main');
    }

    public function show(Request $request, int $id): Response
    {
        $user = Auth::user();

        return Response::view('positions/show', [
            'title' => 'Chi tiết vị trí thực tập',
            'user' => $user,
            'isAdmin' => $user !== null && $user->role === User::ADMIN,
            'positionId' => $id,
            'scripts' => ['/assets/js/modules/positions.js'],
        ], 'layouts/main');
    }
}
