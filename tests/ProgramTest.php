<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Models\User;

/** The programs API on the real schema (FR-26, FR-28). */
final class ProgramTest extends SchemaTestCase
{
    private const INPUT = [
        'program_code' => 'KT', 'program_name' => 'Kế toán', 'department_name' => 'Khoa Kinh tế', 'is_active' => true,
    ];

    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // Program 1 has students and a position; nobody uses program 2.
        self::insertBaseRows();
        $pdo = Database::getInstance()->pdo();
        self::$configured = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $pdo->exec('USE ' . self::DATABASE);
    }

    public static function tearDownAfterClass(): void
    {
        Database::getInstance()->pdo()->exec('USE `' . self::$configured . '`');
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        self::$db->query('DELETE FROM academic_programs WHERE program_id > 1');
        self::insert('academic_programs', [
            'program_id' => 2, 'program_code' => 'P2', 'program_name' => '100% Online', 'is_active' => 0,
        ]);
        self::actAs(User::ADMIN);
        $this->router = new Router();
        foreach (['web', 'api'] as $file) {
            (require dirname(__DIR__) . "/routes/$file.php")($this->router);
        }
    }

    protected function tearDown(): void
    {
        Auth::actAs(null);
    }

    public function testCreateReadUpdateDelete(): void
    {
        $created = $this->send('POST', '/api/programs', ['program_code' => ' KT '] + self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $program = $created->payload['data'];
        $id = $program['program_id'];
        self::assertEquals(['program_id' => $id] + self::INPUT, $program);

        $change = ['program_name' => 'Kiểm toán', 'department_name' => '', 'is_active' => false] + self::INPUT;
        $changed = $this->send('PUT', "/api/programs/$id", $change);
        self::assertSame(200, $changed->status, $changed->body);
        $read = $this->send('GET', "/api/programs/$id")->payload['data'];
        self::assertSame('Kiểm toán', $read['program_name']);
        self::assertNull($read['department_name']);
        self::assertFalse($read['is_active']);
        // Saving the form again without a change is not an error.
        self::assertSame(200, $this->send('PUT', "/api/programs/$id", $change)->status);

        self::assertSame(200, $this->send('DELETE', "/api/programs/$id")->status);
        foreach (['GET', 'PUT', 'DELETE'] as $method) {
            self::assertSame(404, $this->send($method, "/api/programs/$id", self::INPUT)->status, $method);
        }
    }

    public function testWrongInputIsRefused(): void
    {
        foreach ([
            'program_code' => ['', '  ', str_repeat('a', 31), ['x'], null],
            'program_name' => ['', str_repeat('a', 201)],
            'department_name' => [str_repeat('a', 201)],
            'is_active' => ['', null, 'yes', 2],
        ] as $field => $values) {
            foreach ($values as $value) {
                foreach ([['POST', '/api/programs'], ['PUT', '/api/programs/2']] as [$method, $path]) {
                    $response = $this->send($method, $path, [$field => $value] + self::INPUT);
                    $case = "$method $field = " . json_encode($value);
                    self::assertSame(422, $response->status, $case);
                    self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
                }
            }
        }
        self::assertSame(['P1', 'P2'], self::column('SELECT program_code FROM academic_programs ORDER BY 1'));
    }

    public function testTheCodeIsUnique(): void
    {
        foreach ([['POST', '/api/programs'], ['PUT', '/api/programs/2']] as [$method, $path]) {
            // The collation ignores upper and lower case.
            $response = $this->send($method, $path, ['program_code' => 'p1'] + self::INPUT);
            self::assertSame(409, $response->status, $method);
            self::assertSame(['program_code' => 'DUPLICATE'], (array) $response->payload['errors']);
        }
    }

    public function testAUsedProgramCanOnlyBeDeactivated(): void
    {
        $response = $this->send('DELETE', '/api/programs/1');
        self::assertSame(409, $response->status);
        self::assertSame(['program_id' => 'IN_USE'], (array) $response->payload['errors']);

        $input = ['program_code' => 'P1', 'program_name' => 'Program 1', 'is_active' => false];
        self::assertSame(200, $this->send('PUT', '/api/programs/1', $input)->status);
        self::assertSame(200, $this->send('PUT', '/api/programs/1', ['is_active' => true] + $input)->status);

        self::assertSame(200, $this->send('DELETE', '/api/programs/2')->status);
    }

    /** One reference is enough, whichever table it comes from. */
    public function testBothReferencesAreChecked(): void
    {
        self::insert('position_programs', ['position_id' => 1, 'program_id' => 2]);
        self::assertSame(409, $this->send('DELETE', '/api/programs/2')->status);
        self::$db->query('DELETE FROM position_programs WHERE program_id = 2');

        self::$db->query('UPDATE student_profiles SET program_id = 2 WHERE student_id = 3');
        self::assertSame(409, $this->send('DELETE', '/api/programs/2')->status);
        self::$db->query('UPDATE student_profiles SET program_id = 1 WHERE student_id = 3');
        self::assertSame(200, $this->send('DELETE', '/api/programs/2')->status);
    }

    public function testFiltersAndPaging(): void
    {
        $this->send('POST', '/api/programs', self::INPUT);
        foreach ([
            [[], ['KT', 'P1', 'P2'], 3],
            [['q' => 'p1'], ['P1'], 1],
            [['q' => 'kế toán'], ['KT'], 1],
            [['q' => 'khoa kinh'], ['KT'], 1],
            [['q' => '%'], ['P2'], 1],
            [['q' => '_'], [], 0],
            [['q' => "' OR 1=1 -- "], [], 0],
            [['is_active' => '1'], ['KT', 'P1'], 2],
            [['is_active' => '0'], ['P2'], 1],
            [['page' => '2', 'per_page' => '2'], ['P2'], 3],
        ] as [$query, $codes, $total]) {
            $data = $this->send('GET', '/api/programs', query: $query)->payload['data'];
            self::assertSame($codes, array_column($data['items'], 'program_code'), json_encode($query));
            self::assertSame($total, $data['total'], json_encode($query));
        }
        foreach ([['page' => '0'], ['per_page' => '101'], ['is_active' => 'yes']] as $query) {
            self::assertSame(422, $this->send('GET', '/api/programs', query: $query)->status);
        }
    }

    public function testThePageIsForAdmin(): void
    {
        $page = $this->send('GET', '/programs');
        self::assertSame(200, $page->status);
        self::assertStringContainsString('/assets/js/modules/programs.js', $page->body);
        self::actAs(User::STUDENT);
        self::assertSame(403, $this->send('GET', '/programs')->status);
    }

    public function testRoles(): void
    {
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR] as $role) {
            self::actAs($role);
            $list = $this->send('GET', '/api/programs', query: ['is_active' => '0']);
            self::assertSame(['P1'], array_column($list->payload['data']['items'], 'program_code'), $role);
            self::assertSame(200, $this->send('GET', '/api/programs/2')->status, $role);
            $this->assertCannotWrite(403);
        }
        Auth::actAs(null);
        self::assertSame(401, $this->send('GET', '/api/programs')->status);
        self::assertSame(401, $this->send('GET', '/api/programs/1')->status);
        $this->assertCannotWrite(401);
    }

    private function assertCannotWrite(int $status): void
    {
        self::assertSame($status, $this->send('POST', '/api/programs', self::INPUT)->status);
        self::assertSame($status, $this->send('PUT', '/api/programs/2', self::INPUT)->status);
        self::assertSame($status, $this->send('DELETE', '/api/programs/2')->status);
        self::assertSame(['P1', 'P2'], self::column('SELECT program_code FROM academic_programs ORDER BY 1'));
    }

    private static function actAs(string $role): void
    {
        Auth::actAs(new User(1, $role, 'U', 'u@example.test', $role === User::COMPANY_SUPERVISOR ? 1 : null));
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $query
     */
    private function send(string $method, string $path, array $body = [], array $query = []): Response
    {
        return (new App($this->router))->handle(new Request(
            $method,
            $path,
            $query,
            body: (string) json_encode($body),
            headers: ['content-type' => 'application/json', 'x-csrf-token' => Csrf::token()]
        ));
    }
}
