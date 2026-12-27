<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Exceptions\ForbiddenException;
use App\Core\Response;
use App\Policies\Policy;
use PHPUnit\Framework\TestCase;

final class ContractTest extends TestCase
{
    public function testResponsesHaveOneFormat(): void
    {
        self::assertSame(
            '{"success":true,"data":{"id":7},"message":"","errors":{}}',
            json_encode(Response::ok(['id' => 7])->payload)
        );

        $error = Response::error('Full', 409, ['position_id' => 'FULL']);
        self::assertSame(409, $error->status);
        self::assertSame(
            '{"success":false,"data":null,"message":"Full","errors":{"position_id":"FULL"}}',
            json_encode($error->payload)
        );
    }

    public function testPolicyRefusesWith403(): void
    {
        Policy::authorize(true);
        try {
            Policy::authorize(false);
            self::fail('No exception');
        } catch (ForbiddenException $e) {
            self::assertSame(403, $e->status);
        }
    }
}
