<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Exceptions\NotFoundException;
use App\Models\User;
use InvalidArgumentException;
use LogicException;

/**
 * Finds the controller for an address. Example for routes/api.php:
 *
 *   $router->get('/api/programs', [ProgramController::class, 'index'], Router::LOGGED_IN);
 *   $router->put('/api/programs/{id}', [ProgramController::class, 'update'], [User::ADMIN]);
 *
 * The method gets the request, then the numbers from the address, and returns a Response:
 *
 *   public function update(Request $request, int $id): Response
 *
 * The roles are required, so nobody can forget them. AuthMiddleware and RoleMiddleware check them.
 */
final class Router
{
    /** Everyone, even without logging in. */
    public const PUBLIC = ['PUBLIC'];

    /** Every logged-in user, whatever the role. */
    public const LOGGED_IN = ['LOGGED_IN'];

    /** Like LOGGED_IN, but also open while a new account must still change its password. */
    public const OWN_ACCOUNT = ['OWN_ACCOUNT'];

    private const ROLES = [User::ADMIN, User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR];

    /** @var array<string, array<string, Route>> method => address => route */
    private array $routes = [];

    /**
     * @param array{class-string, string} $action
     * @param list<string> $roles
     */
    public function get(string $path, array $action, array $roles): void
    {
        $this->add('GET', $path, $action, $roles);
    }

    /**
     * @param array{class-string, string} $action
     * @param list<string> $roles
     */
    public function post(string $path, array $action, array $roles): void
    {
        $this->add('POST', $path, $action, $roles);
    }

    /**
     * @param array{class-string, string} $action
     * @param list<string> $roles
     */
    public function put(string $path, array $action, array $roles): void
    {
        $this->add('PUT', $path, $action, $roles);
    }

    /**
     * @param array{class-string, string} $action
     * @param list<string> $roles
     */
    public function delete(string $path, array $action, array $roles): void
    {
        $this->add('DELETE', $path, $action, $roles);
    }

    /** @throws NotFoundException also when the address exists with another method */
    public function match(string $method, string $path): Route
    {
        foreach ($this->routes[$method] ?? [] as $pattern => $route) {
            // {id} is a positive whole number, so "/api/programs/abc" is simply not found.
            $regex = '#^' . preg_replace('/\{\w+\}/', '([1-9]\d{0,9})', $pattern) . '$#D';
            if (preg_match($regex, $path, $match) === 1) {
                return new Route($route->action, $route->roles, array_map('intval', array_slice($match, 1)));
            }
        }

        throw new NotFoundException('Không tìm thấy địa chỉ này.');
    }

    /**
     * @param array{class-string, string} $action
     * @param list<string> $roles
     */
    private function add(string $method, string $path, array $action, array $roles): void
    {
        $known = $roles === self::PUBLIC || $roles === self::LOGGED_IN || $roles === self::OWN_ACCOUNT
            || ($roles !== [] && array_diff($roles, self::ROLES) === []);
        if (!$known) {
            throw new InvalidArgumentException("Wrong roles for $method $path.");
        }
        // Two members using the same address would otherwise hide each other's work.
        if (isset($this->routes[$method][$path])) {
            throw new LogicException("$method $path is defined twice.");
        }
        $this->routes[$method][$path] = new Route($action, $roles);
    }
}
