<?php

declare(strict_types=1);

use App\Core\Router;

// API routes: every path starts with /api and returns JSON (spec 8.4).
// Edit only inside your own block, so that merges do not conflict.
// See app/Core/Router.php for examples.
return static function (Router $router): void {
    // ===== M1 START: auth, users, students, programs, companies, proposals =====
    $router->post('/api/auth/login', [App\Controllers\Api\AuthController::class, 'login'], Router::PUBLIC);
    $router->post('/api/auth/logout', [App\Controllers\Api\AuthController::class, 'logout'], Router::OWN_ACCOUNT);
    $router->post('/api/auth/change-password', [App\Controllers\Api\AuthController::class, 'changePassword'], Router::OWN_ACCOUNT);

    // ===== M1 END =====


    // ===== M2 START: positions, quotas, applications, assignments =====

    // ===== M2 END =====


    // ===== M3 START: milestones, journals, feedback, notifications, compliance =====

    // ===== M3 END =====


    // ===== M4 START: semesters, company-evaluations, lecturer-evaluations, final-grades, dashboard, reports =====

    // ===== M4 END =====
};
