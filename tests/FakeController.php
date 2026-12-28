<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use RuntimeException;

/** Actions that HttpTest calls through the router. */
final class FakeController
{
    public function echoAction(Request $request, int ...$params): Response
    {
        return Response::ok($params);
    }

    public function refuseAction(): Response
    {
        throw new HttpException(409, 'Vị trí đã đủ chỉ tiêu.', ['position_id' => 'FULL']);
    }

    public function crashAction(): Response
    {
        throw new RuntimeException('secret');
    }
}
