<?php

declare(strict_types=1);

use App\Controllers\Web\HomeController;
use App\Controllers\Web\PositionController;
use App\Core\Router;
use App\Models\User;

// Page routes: they return HTML.
// Edit only inside your own block, so that merges do not conflict.
// See app/Core/Router.php for examples.
return static function (Router $router): void {
    // ===== M1 START: login, password, users, students, programs, companies, proposals =====
    $router->get('/', [HomeController::class, 'index'], Router::LOGGED_IN);
    $router->get('/login', [App\Controllers\Web\AuthController::class, 'login'], Router::PUBLIC);
    $router->get('/change-password', [App\Controllers\Web\AuthController::class, 'changePassword'], Router::OWN_ACCOUNT);
    // ===== M1 END =====


    // ===== M2 START: positions, quotas, applications, assignments =====
    $router->get('/positions', [PositionController::class, 'index'], [User::ADMIN, User::STUDENT]);
    $router->get('/positions/{id}', [PositionController::class, 'show'], [User::ADMIN, User::STUDENT]);
    // ===== M2 END =====


    // ===== M3 START: my internship, journals, at-risk list, notifications =====

    // ===== M3 END =====


    // ===== M4 START: dashboard, semesters, score forms, grades, reports =====

    // ===== M4 END =====
};
