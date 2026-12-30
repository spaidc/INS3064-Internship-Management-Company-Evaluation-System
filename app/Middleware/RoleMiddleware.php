<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Request;
use App\Core\Route;
use App\Core\Router;

/** Layer 2 of BR-12: may this role use the address? Layer 3, the owner of the record, is Policy. */
final class RoleMiddleware implements Middleware
{
    private const ANY_ROLE = [Router::PUBLIC, Router::LOGGED_IN, Router::OWN_ACCOUNT];

    public function check(Request $request, Route $route): void
    {
        if (in_array($route->roles, self::ANY_ROLE, true)) {
            return;
        }
        if (!in_array(Auth::user()?->role, $route->roles, true)) {
            throw new ForbiddenException();
        }
    }
}
