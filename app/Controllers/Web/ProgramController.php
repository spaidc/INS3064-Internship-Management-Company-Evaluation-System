<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Core\Response;

final class ProgramController
{
    /** Only the page. programs.js reads and changes the data through /api/programs, without a reload. */
    public function index(Request $request): Response
    {
        return Response::view('master/programs', [
            'title' => 'Chương trình học',
            'scripts' => ['/assets/js/modules/programs.js'],
        ]);
    }
}
