<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Url;
use App\Core\View;
use App\Models\User;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpTest extends TestCase
{
    private Router $router;

    private string $log;

    private string $oldLog;

    protected function setUp(): void
    {
        $this->router = new Router();
        Auth::actAs(new User(id: 1, role: User::ADMIN, fullName: 'Admin', email: 'admin@example.test'));
        $this->log = (string) tempnam(sys_get_temp_dir(), 'log');
        $this->oldLog = (string) ini_set('error_log', $this->log);
    }

    protected function tearDown(): void
    {
        Auth::actAs(null);
        ini_set('error_log', $this->oldLog);
        unlink($this->log);
    }

    public function testNumbersFromTheAddressReachTheController(): void
    {
        $this->router->put('/api/things/{id}/parts/{part}', [FakeController::class, 'echoAction'], [User::ADMIN]);
        $response = $this->send('PUT', '/api/things/12/parts/3');
        self::assertSame([12, 3], $response->payload['data']);
    }

    #[DataProvider('unknownAddresses')]
    public function testUnknownAddressIs404(string $method, string $path): void
    {
        $this->router->get('/api/things/{id}', [FakeController::class, 'echoAction'], Router::PUBLIC);
        $response = $this->send($method, $path);
        self::assertSame(404, $response->status);
        self::assertFalse($response->payload['success']);
    }

    /** @return list<array{string, string}> */
    public static function unknownAddresses(): array
    {
        return [
            ['GET', '/api/other'],
            ['POST', '/api/things/1'],
            ['GET', '/api/things/abc'],
            ['GET', '/api/things/0'],
            ['GET', '/api/things/1/edit'],
            ['GET', "/api/things/1\n"],
            ['GET', '/api/things/99999999999'],
        ];
    }

    public function testSameAddressTwiceIsRefused(): void
    {
        $this->router->get('/a', [FakeController::class, 'echoAction'], Router::PUBLIC);
        $this->expectException(LogicException::class);
        $this->router->get('/a', [FakeController::class, 'echoAction'], Router::PUBLIC);
    }

    /** @param list<string> $roles */
    #[DataProvider('wrongRoles')]
    public function testWrongRolesAreRefused(array $roles): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->router->get('/a', [FakeController::class, 'echoAction'], $roles);
    }

    /** @return list<array{list<string>}> */
    public static function wrongRoles(): array
    {
        return [[[]], [['admin']], [[User::ADMIN, 'PUBLIC']]];
    }

    public function testRefusalKeepsItsReason(): void
    {
        $this->router->post('/api/things', [FakeController::class, 'refuseAction'], Router::PUBLIC);
        $response = $this->send('POST', '/api/things');
        self::assertSame(409, $response->status);
        self::assertSame(
            '{"success":false,"data":null,"message":"Vị trí đã đủ chỉ tiêu.","errors":{"position_id":"FULL"}}',
            $response->body
        );
        self::assertSame('', file_get_contents($this->log));
    }

    public function testChangesNeedTheCsrfToken(): void
    {
        foreach (['get', 'post', 'put', 'delete'] as $method) {
            $this->router->$method('/api/things', [FakeController::class, 'echoAction'], Router::PUBLIC);
        }
        $_SESSION = [];
        self::assertSame(403, $this->send('POST', '/api/things', '')->status, 'No token exists yet');

        $token = Csrf::token();
        self::assertSame($token, Csrf::token());
        foreach (['POST', 'PUT', 'DELETE'] as $method) {
            self::assertSame(403, $this->send($method, '/api/things', '')->status);
            self::assertSame(403, $this->send($method, '/api/things', str_repeat('0', 64))->status);
            self::assertSame(200, $this->send($method, '/api/things', $token)->status);
        }
        self::assertSame(200, $this->send('GET', '/api/things', '')->status);
    }

    public function testUnexpectedErrorIsLoggedButNotShown(): void
    {
        $this->router->get('/api/things', [FakeController::class, 'crashAction'], Router::PUBLIC);
        $this->router->get('/things', [FakeController::class, 'crashAction'], Router::PUBLIC);
        foreach (['/api/things', '/things'] as $path) {
            $response = $this->send('GET', $path);
            self::assertSame(500, $response->status);
            self::assertStringNotContainsString('secret', $response->body);
            self::assertStringContainsString("GET $path: RuntimeException: secret", (string) file_get_contents($this->log));
        }
    }

    public function testPageErrorsAreHtml(): void
    {
        $response = $this->send('GET', '/nothing');
        self::assertSame(404, $response->status);
        self::assertStringContainsString('<!DOCTYPE html>', $response->body);
    }

    public function testInputComesFromJsonOrForm(): void
    {
        $json = ['content-type' => 'application/json; charset=utf-8'];
        self::assertSame(['a' => 'ă'], (new Request('POST', '/', body: '{"a":"ă"}', headers: $json))->input());
        self::assertSame([], (new Request('POST', '/', headers: $json))->input());
        self::assertSame(['a' => '1'], (new Request('POST', '/', form: ['a' => '1']))->input());

        try {
            (new Request('POST', '/', body: '{"a":', headers: $json))->input();
            self::fail('No exception');
        } catch (HttpException $e) {
            self::assertSame(422, $e->status);
        }
    }

    public function testQueryIgnoresValuesThatAreNotText(): void
    {
        $request = new Request('GET', '/', ['q' => ' an ', 'status' => ['x']]);
        self::assertSame('an', $request->query('q'));
        self::assertSame('ALL', $request->query('status', 'ALL'));
    }

    #[DataProvider('installFolders')]
    public function testAddressWorksInAnyFolder(string $script, string $uri, string $base, string $path): void
    {
        $server = $_SERVER;
        try {
            $_SERVER = ['SCRIPT_NAME' => $script, 'REQUEST_URI' => $uri, 'REQUEST_METHOD' => 'GET'] + $server;
            self::assertSame($path, Request::fromGlobals()->path);
            self::assertSame($base . '/login', Url::to('/login'));
        } finally {
            $_SERVER = $server;
        }
    }

    /** @return list<array{string, string, string, string}> */
    public static function installFolders(): array
    {
        return [
            ['/internship/public/index.php', '/internship/api/a?x=/b', '/internship', '/api/a'],
            ['/internship/public/index.php', '/internship/', '/internship', '/'],
            ['/internship/public/index.php', '/internship/public/a/', '/internship/public', '/a'],
            ['/public/index.php', '/a', '', '/a'],
            ['/index.php', '/a', '', '/a'],
            ['/my app/public/index.php', '/my%20app/a', '/my%20app', '/a'],
        ];
    }

    public function testViewEscapesText(): void
    {
        self::assertSame('&lt;b&gt; &quot;&#039;', View::e('<b> "\''));
    }

    private function send(string $method, string $path, ?string $token = null): Response
    {
        return (new App($this->router))->handle(new Request($method, $path, headers: ['x-csrf-token' => $token ?? Csrf::token()]));
    }
}
