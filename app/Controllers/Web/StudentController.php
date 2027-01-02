<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;

final class StudentController
{
    /** Only the page. students.js reads and changes the data through /api/students, without a reload. */
    public function index(Request $request): Response
    {
        return Response::view('master/students', [
            'title' => 'Sinh viên',
            'scripts' => ['/assets/js/modules/temporary-password.js', '/assets/js/modules/students.js'],
        ]);
    }
}
