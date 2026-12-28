<?php

declare(strict_types=1);

namespace App\Core;

final class Route
{
    /**
     * @param array{class-string, string} $action controller class and method
     * @param list<string> $roles
     * @param list<int> $params the numbers in the address
     */
    public function __construct(
        public readonly array $action,
        public readonly array $roles,
        public readonly array $params = [],
    ) {
    }
}
