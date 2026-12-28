<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Route;

/** A check that runs before every controller. App lists them in order. */
interface Middleware
{
    /** @throws HttpException to stop the request */
    public function check(Request $request, Route $route): void;
}
