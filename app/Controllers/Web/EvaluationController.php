<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class EvaluationController
{
    /** Admin evaluation overview and reopen screen (FR-21, FR-22, BR-09). */
    public function index(Request $request): Response
    {
        return Response::view('evaluations/index', [
            'title' => 'Phiếu đánh giá',
            'user' => Auth::user(),
            'scripts' => ['/assets/js/modules/admin-evaluations.js'],
        ]);
    }

    /** Company supervisor score list and modal form (FR-21, FR-23, BR-08, BR-09). */
    public function company(Request $request): Response
    {
        return Response::view('evaluations/company', [
            'title' => 'Chấm điểm doanh nghiệp',
            'user' => Auth::user(),
            'scripts' => ['/assets/js/modules/company-evaluations.js'],
        ]);
    }

    /** Lecturer score list and modal form (FR-22, FR-23, BR-08, BR-09). */
    public function lecturer(Request $request): Response
    {
        return Response::view('evaluations/lecturer', [
            'title' => 'Chấm điểm sinh viên',
            'user' => Auth::user(),
            'scripts' => ['/assets/js/modules/lecturer-evaluations.js'],
        ]);
    }
}
