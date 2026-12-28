<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Request;
use App\Core\Route;

/** Every request that is not a GET needs the token, login included. No route can switch this off. */
final class CsrfMiddleware implements Middleware
{
    public function check(Request $request, Route $route): void
    {
        if ($request->method !== 'GET' && !Csrf::isValid($request->header('X-CSRF-Token'))) {
            throw new ForbiddenException('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
        }
    }
}
