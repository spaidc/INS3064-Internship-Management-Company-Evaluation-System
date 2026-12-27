<?php

declare(strict_types=1);

use App\Core\Router;

// Page routes: they return HTML.
// Edit only inside your own block, so that merges do not conflict.
// The Router class arrives with M1-03; public/index.php loads this file from then on.
return static function (Router $router): void {
    // ===== M1 START: login, password, users, students, programs, companies, proposals =====

    // ===== M1 END =====


    // ===== M2 START: positions, quotas, applications, assignments =====

    // ===== M2 END =====


    // ===== M3 START: my internship, journals, at-risk list, notifications =====

    // ===== M3 END =====


    // ===== M4 START: dashboard, semesters, score forms, grades, reports =====

    // ===== M4 END =====
};
