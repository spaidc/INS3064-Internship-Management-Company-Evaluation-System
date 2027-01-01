<?php

declare(strict_types=1);

use App\Controllers\Api\CompanyEvaluationController;
use App\Controllers\Api\LecturerEvaluationController;
use App\Controllers\Api\PositionController;
use App\Controllers\Api\QuotaController;
use App\Controllers\Api\SemesterController;
use App\Core\Router;
use App\Models\User;

// API routes: every path starts with /api and returns JSON (spec 8.4).
// Edit only inside your own block, so that merges do not conflict.
// See app/Core/Router.php for examples.
return static function (Router $router): void {
    // ===== M1 START: auth, users, students, programs, companies, proposals =====
    $router->post('/api/auth/login', [App\Controllers\Api\AuthController::class, 'login'], Router::PUBLIC);
    $router->post('/api/auth/logout', [App\Controllers\Api\AuthController::class, 'logout'], Router::OWN_ACCOUNT);
    $router->post('/api/auth/change-password', [App\Controllers\Api\AuthController::class, 'changePassword'], Router::OWN_ACCOUNT);

    $router->get('/api/programs', [App\Controllers\Api\ProgramController::class, 'index'], Router::LOGGED_IN);
    $router->get('/api/programs/{id}', [App\Controllers\Api\ProgramController::class, 'show'], Router::LOGGED_IN);
    $router->post('/api/programs', [App\Controllers\Api\ProgramController::class, 'store'], [User::ADMIN]);
    $router->put('/api/programs/{id}', [App\Controllers\Api\ProgramController::class, 'update'], [User::ADMIN]);
    $router->delete('/api/programs/{id}', [App\Controllers\Api\ProgramController::class, 'destroy'], [User::ADMIN]);

    $router->get('/api/companies', [App\Controllers\Api\CompanyController::class, 'index'], [User::ADMIN]);
    $router->get('/api/companies/{id}', [App\Controllers\Api\CompanyController::class, 'show'], [User::ADMIN]);
    $router->post('/api/companies', [App\Controllers\Api\CompanyController::class, 'store'], [User::ADMIN]);
    $router->put('/api/companies/{id}', [App\Controllers\Api\CompanyController::class, 'update'], [User::ADMIN]);
    $router->delete('/api/companies/{id}', [App\Controllers\Api\CompanyController::class, 'destroy'], [User::ADMIN]);

    // ===== M1 END =====


    // ===== M2 START: positions, quotas, applications, assignments =====
    $router->get('/api/positions', [PositionController::class, 'index'], [User::ADMIN, User::STUDENT]);
    $router->get('/api/positions/{id}', [PositionController::class, 'show'], [User::ADMIN, User::STUDENT]);
    $router->post('/api/positions', [PositionController::class, 'store'], [User::ADMIN]);
    $router->put('/api/positions/{id}', [PositionController::class, 'update'], [User::ADMIN]);
    $router->delete('/api/positions/{id}', [PositionController::class, 'destroy'], [User::ADMIN]);

    $router->get('/api/quotas', [QuotaController::class, 'index'], [User::ADMIN]);
    $router->get('/api/quotas/{companyId}/{semesterId}', [QuotaController::class, 'show'], [User::ADMIN]);
    $router->post('/api/quotas', [QuotaController::class, 'store'], [User::ADMIN]);
    $router->put('/api/quotas/{companyId}/{semesterId}', [QuotaController::class, 'update'], [User::ADMIN]);
    $router->delete('/api/quotas/{companyId}/{semesterId}', [QuotaController::class, 'destroy'], [User::ADMIN]);
    // ===== M2 END =====


    // ===== M3 START: milestones, journals, feedback, notifications, compliance =====
    $router->get('/api/journals', [App\Controllers\Api\JournalController::class, 'index'], Router::LOGGED_IN);
    $router->get('/api/journals/assignments', [App\Controllers\Api\JournalController::class, 'assignments'], Router::LOGGED_IN);
    $router->get('/api/journals/timeline/{assignmentId}', [App\Controllers\Api\JournalController::class, 'timeline'], Router::LOGGED_IN);
    $router->get('/api/journals/{id}', [App\Controllers\Api\JournalController::class, 'show'], Router::LOGGED_IN);
    $router->post('/api/journals', [App\Controllers\Api\JournalController::class, 'store'], [User::STUDENT]);
    $router->put('/api/journals/{id}', [App\Controllers\Api\JournalController::class, 'update'], [User::STUDENT]);
    $router->delete('/api/journals/{id}', [App\Controllers\Api\JournalController::class, 'destroy'], [User::STUDENT]);
    $router->post('/api/journals/{id}/submit', [App\Controllers\Api\JournalController::class, 'submit'], [User::STUDENT]);

    $router->get('/api/notifications', [App\Controllers\Api\NotificationController::class, 'index'], Router::LOGGED_IN);
    $router->get('/api/notifications/unread-count', [App\Controllers\Api\NotificationController::class, 'unreadCount'], Router::LOGGED_IN);
    $router->post('/api/notifications/read-all', [App\Controllers\Api\NotificationController::class, 'readAll'], Router::LOGGED_IN);
    $router->post('/api/notifications/{id}/read', [App\Controllers\Api\NotificationController::class, 'read'], Router::LOGGED_IN);
    $router->delete('/api/notifications/{id}', [App\Controllers\Api\NotificationController::class, 'destroy'], Router::LOGGED_IN);
    // ===== M3 END =====


    // ===== M4 START: semesters, company-evaluations, lecturer-evaluations, final-grades, dashboard, reports =====
    $router->get('/api/semesters', [SemesterController::class, 'index'], Router::LOGGED_IN);
    $router->get('/api/semesters/{id}', [SemesterController::class, 'show'], Router::LOGGED_IN);
    $router->get('/api/semesters/{id}/active-assignments', [SemesterController::class, 'activeAssignments'], [User::ADMIN]);
    $router->post('/api/semesters', [SemesterController::class, 'store'], [User::ADMIN]);
    $router->put('/api/semesters/{id}', [SemesterController::class, 'update'], [User::ADMIN]);
    $router->delete('/api/semesters/{id}', [SemesterController::class, 'destroy'], [User::ADMIN]);

    $router->get('/api/company-evaluations', [CompanyEvaluationController::class, 'index'], [User::ADMIN, User::COMPANY_SUPERVISOR]);
    $router->get('/api/company-evaluations/{id}', [CompanyEvaluationController::class, 'show'], [User::ADMIN, User::COMPANY_SUPERVISOR]);
    $router->post('/api/company-evaluations', [CompanyEvaluationController::class, 'store'], [User::COMPANY_SUPERVISOR]);
    $router->put('/api/company-evaluations/{id}', [CompanyEvaluationController::class, 'update'], [User::COMPANY_SUPERVISOR]);
    $router->delete('/api/company-evaluations/{id}', [CompanyEvaluationController::class, 'destroy'], [User::COMPANY_SUPERVISOR]);
    $router->post('/api/company-evaluations/{id}/submit', [CompanyEvaluationController::class, 'submit'], [User::COMPANY_SUPERVISOR]);

    $router->get('/api/lecturer-evaluations', [LecturerEvaluationController::class, 'index'], [User::ADMIN, User::LECTURER]);
    $router->get('/api/lecturer-evaluations/{id}', [LecturerEvaluationController::class, 'show'], [User::ADMIN, User::LECTURER]);
    $router->post('/api/lecturer-evaluations', [LecturerEvaluationController::class, 'store'], [User::LECTURER]);
    $router->put('/api/lecturer-evaluations/{id}', [LecturerEvaluationController::class, 'update'], [User::LECTURER]);
    $router->delete('/api/lecturer-evaluations/{id}', [LecturerEvaluationController::class, 'destroy'], [User::LECTURER]);
    $router->post('/api/lecturer-evaluations/{id}/submit', [LecturerEvaluationController::class, 'submit'], [User::LECTURER]);
    // ===== M4 END =====
};
