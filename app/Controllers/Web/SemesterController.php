<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;

final class SemesterController
{
    /** Renders the semester management shell; semesters.js talks to /api/semesters without page reloads. */
    public function index(Request $request): Response
    {
        return Response::view('master/semesters', [
            'title' => 'Kỳ thực tập',
            'scripts' => ['/assets/js/modules/semesters.js'],
        ]);
    }
}
