<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\HttpException;
use Throwable;

/** One request from start to end: find the route, call the controller, turn errors into answers. */
final class App
{
    public function __construct(private readonly Router $router)
    {
    }

    public static function run(): void
    {
        $request = Request::fromGlobals();
        try {
            $router = new Router();
            foreach (['web', 'api'] as $file) {
                (require dirname(__DIR__, 2) . "/routes/$file.php")($router);
            }
            $response = (new self($router))->handle($request);
        } catch (Throwable $e) {
            $response = self::failure($request, $e);
        }
        $response->send();
    }

    public function handle(Request $request): Response
    {
        try {
            $route = $this->router->match($request->method, $request->path);
            [$class, $method] = $route->action;

            return (new $class())->$method($request, ...$route->params);
        } catch (Throwable $e) {
            return self::failure($request, $e);
        }
    }

    /** An HttpException is meant for the user. Anything else is logged, and the user sees no details. */
    private static function failure(Request $request, Throwable $e): Response
    {
        if ($e instanceof HttpException) {
            [$status, $message, $errors] = [$e->status, $e->getMessage(), $e->errors];
        } else {
            error_log("$request->method $request->path: $e");
            [$status, $message, $errors] = [500, 'Hệ thống gặp lỗi. Vui lòng thử lại sau.', []];
        }

        return $request->isApi()
            ? Response::error($message, $status, $errors)
            : Response::view('errors/error', ['message' => $message], null, $status);
    }
}
