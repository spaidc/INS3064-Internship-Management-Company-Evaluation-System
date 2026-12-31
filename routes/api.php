<?php

declare(strict_types=1);

use App\Controllers\Api\PositionController;
use App\Controllers\Api\QuotaController;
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
    $router->get('/api/notifications', [App\Controllers\Api\NotificationController::class, 'index'], Router::LOGGED_IN);
    $router->get('/api/notifications/unread-count', [App\Controllers\Api\NotificationController::class, 'unreadCount'], Router::LOGGED_IN);
    $router->post('/api/notifications/read-all', [App\Controllers\Api\NotificationController::class, 'readAll'], Router::LOGGED_IN);
    $router->post('/api/notifications/{id}/read', [App\Controllers\Api\NotificationController::class, 'read'], Router::LOGGED_IN);
    $router->delete('/api/notifications/{id}', [App\Controllers\Api\NotificationController::class, 'destroy'], Router::LOGGED_IN);
    // ===== M3 END =====


    // ===== M4 START: semesters, company-evaluations, lecturer-evaluations, final-grades, dashboard, reports =====

    // ===== M4 END =====
};
