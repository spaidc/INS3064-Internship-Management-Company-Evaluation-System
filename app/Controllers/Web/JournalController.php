<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\JournalService;

/**
 * Web pages for weekly journals timeline & editor (M3-07: FR-16, BR-12).
 * All data loading and CRUD happen via fetch to /api/journals.
 */
final class JournalController
{
    public function index(Request $request): Response
    {
        $user = self::requireUser();
        $assignmentId = self::positiveInt($request->query('assignment_id'));
        $week = self::positiveInt($request->query('week'));

        if ($assignmentId !== null) {
            // Enforce BR-12 ownership early so tampered ?assignment_id= returns 403/404.
            (new JournalService())->timeline($user, $assignmentId);
        }

        return $this->renderPage($user, $assignmentId, $week);
    }

    public function show(Request $request, int $id): Response
    {
        $user = self::requireUser();
        // Enforce BR-12 ownership on /journals/{id} links (e.g. from notifications, Test 13).
        $journal = (new JournalService())->get($user, $id);

        return $this->renderPage($user, (int) $journal['assignment_id'], (int) $journal['week_number']);
    }

    private function renderPage(User $user, ?int $initialAssignmentId, ?int $initialWeek): Response
    {
        $title = $user->role === User::LECTURER ? 'Duyệt nhật ký tuần' : 'Nhật ký tuần';

        return Response::view('journals/index', [
            'title' => $title,
            'initialAssignmentId' => $initialAssignmentId,
            'initialWeek' => $initialWeek,
            'styles' => ['/assets/css/journals.css'],
            'scripts' => [
                '/assets/js/modules/notification-bell.js',
                '/assets/js/modules/journals.js',
            ],
        ]);
    }

    private static function requireUser(): User
    {
        return Auth::user() ?? throw new HttpException(401, 'Vui lòng đăng nhập.');
    }

    private static function positiveInt(string $raw): ?int
    {
        $id = filter_var(trim($raw), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);

        return $id === false ? null : $id;
    }
}
