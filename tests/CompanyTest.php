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

/** The companies API and pages on the real schema (FR-05, BR-22). */
final class CompanyTest extends SchemaTestCase
{
    private const INPUT = [
        'company_name' => 'Công ty Sao Mai', 'tax_code' => '0102030405', 'contact_email' => 'hr@saomai.test',
        'contact_phone' => '024 1234', 'industry' => 'Phần mềm', 'website' => 'https://saomai.test',
        'address' => 'Hà Nội', 'description' => 'Mô tả', 'status' => 'ACTIVE',
    ];

    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // Company 1 (C1, tax code 0101) has a supervisor, a position and a quota; nobody uses company 2.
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
        self::$db->query('DELETE FROM companies WHERE company_id > 1');
        self::insert('companies', [
            'company_id' => 2, 'company_name' => '100% Việt', 'status' => 'INACTIVE',
            'created_at' => '2027-01-05 08:00:00',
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
        $created = $this->send('POST', '/api/companies', ['tax_code' => ' 0102 030 405 '] + self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $company = $created->payload['data'];
        $id = $company['company_id'];
        self::assertEquals(self::INPUT, array_intersect_key($company, self::INPUT));
        self::assertSame([], $company['supervisors']);

        $change = ['company_name' => 'Tên mới', 'industry' => '', 'status' => 'INACTIVE'] + self::INPUT;
        self::assertSame(200, $this->send('PUT', "/api/companies/$id", $change)->status);
        $read = $this->send('GET', "/api/companies/$id")->payload['data'];
        self::assertSame(['Tên mới', null, 'INACTIVE'], [$read['company_name'], $read['industry'], $read['status']]);
        self::assertSame($company['created_at'], $read['created_at']);
        self::assertSame(200, $this->send('PUT', "/api/companies/$id", $change)->status, 'saved again, no change');

        self::assertSame(200, $this->send('DELETE', "/api/companies/$id")->status);
        foreach (['GET', 'PUT', 'DELETE'] as $method) {
            self::assertSame(404, $this->send($method, "/api/companies/$id", self::INPUT)->status, $method);
        }
        self::assertSame(404, $this->send('GET', "/companies/$id")->status);
    }

    public function testWrongInputIsRefused(): void
    {
        foreach ([
            'company_name' => ['', '  ', str_repeat('a', 201), ['x'], null],
            'tax_code' => [str_repeat('1', 31)],
            'contact_email' => ['abc'],
            'contact_phone' => [str_repeat('1', 31)],
            'industry' => [str_repeat('a', 151)],
            'website' => ['saomai.test', 'javascript:alert(1)'],
            'address' => [str_repeat('a', 256)],
            'description' => [str_repeat('a', 5001)],
            'status' => ['', 'active', 'OPEN', null],
            'confirm_same_name' => ['yes'],
        ] as $field => $values) {
            foreach ($values as $value) {
                foreach ([['POST', '/api/companies'], ['PUT', '/api/companies/2']] as [$method, $path]) {
                    $response = $this->send($method, $path, [$field => $value] + self::INPUT);
                    $case = "$method $field = " . json_encode($value);
                    self::assertSame(422, $response->status, $case);
                    self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
                }
            }
        }
        $this->assertNothingChanged();
    }

    /** BR-22: the tax code is unique, however it is typed, and it is reported before the name. */
    public function testTheTaxCodeIsUnique(): void
    {
        foreach ([['POST', '/api/companies'], ['PUT', '/api/companies/2']] as [$method, $path]) {
            foreach ([[], ['company_name' => 'C1'], ['confirm_same_name' => true]] as $extra) {
                $response = $this->send($method, $path, $extra + ['tax_code' => '01 01'] + self::INPUT);
                self::assertSame(409, $response->status, $method);
                self::assertSame(['tax_code' => 'DUPLICATE'], (array) $response->payload['errors']);
            }
        }
        $this->assertNothingChanged();
    }

    /** BR-22: no tax code is NULL, and many companies may have none. */
    public function testManyCompaniesHaveNoTaxCode(): void
    {
        foreach (['A', 'B'] as $name) {
            $input = ['company_name' => $name, 'tax_code' => ' '] + self::INPUT;
            self::assertSame(201, $this->send('POST', '/api/companies', $input)->status);
        }
        self::assertSame(['3'], self::column('SELECT COUNT(*) FROM companies WHERE tax_code IS NULL'));
    }

    /** BR-22: the same name is a warning, and nothing is saved until Admin accepts it. */
    public function testTheSameNameNeedsAYes(): void
    {
        foreach ([['POST', '/api/companies', 201], ['PUT', '/api/companies/2', 200]] as [$method, $path, $saved]) {
            $input = ['company_name' => 'c1', 'tax_code' => ''] + self::INPUT;
            $response = $this->send($method, $path, $input);
            self::assertSame(409, $response->status, $method);
            self::assertSame(['company_name' => 'SAME_NAME'], (array) $response->payload['errors']);
            self::assertStringContainsString('C1 (mã số thuế 0101)', $response->payload['message']);
            $this->assertNothingChanged();

            self::assertSame($saved, $this->send($method, $path, ['confirm_same_name' => true] + $input)->status);
            // The name was accepted, so another change does not ask again.
            $id = self::column("SELECT MAX(company_id) FROM companies WHERE company_name = 'c1'")[0];
            $again = $this->send('PUT', "/api/companies/$id", ['contact_phone' => '1'] + $input);
            self::assertSame(200, $again->status, $again->body);
            $this->setUp();
        }
    }

    public function testAUsedCompanyCanOnlyBeDeactivated(): void
    {
        $response = $this->send('DELETE', '/api/companies/1');
        self::assertSame(409, $response->status);
        self::assertSame(['company_id' => 'IN_USE'], (array) $response->payload['errors']);
        $input = ['company_name' => 'C1', 'tax_code' => '0101', 'status' => 'INACTIVE'];
        self::assertSame(200, $this->send('PUT', '/api/companies/1', $input)->status);
        self::assertSame(200, $this->send('PUT', '/api/companies/1', ['status' => 'ACTIVE'] + $input)->status);
        self::assertSame(200, $this->send('DELETE', '/api/companies/2')->status);
    }

    /** One reference is enough, whichever table it comes from. */
    public function testEveryReferenceIsChecked(): void
    {
        foreach ([
            'users' => ['company_id' => 2] + self::user('s2@example.test', User::COMPANY_SUPERVISOR),
            'internship_positions' => ['company_id' => 2] + self::position(),
            'company_semester_quotas' => ['company_id' => 2, 'semester_id' => 1, 'max_interns' => 1],
        ] as $table => $row) {
            self::insert($table, $row);
            self::assertSame(409, $this->send('DELETE', '/api/companies/2')->status, $table);
            self::$db->query("DELETE FROM $table WHERE company_id = 2");
        }
        self::assertSame(200, $this->send('DELETE', '/api/companies/2')->status);
    }

    public function testFiltersAndPaging(): void
    {
        $this->send('POST', '/api/companies', self::INPUT);
        foreach ([
            [[], ['100% Việt', 'C1', 'Công ty Sao Mai'], 3],
            [['q' => 'sao mai'], ['Công ty Sao Mai'], 1],
            [['q' => '0101'], ['C1'], 1],
            [['q' => 'phần mềm'], ['Công ty Sao Mai'], 1],
            [['q' => 'hr@'], ['Công ty Sao Mai'], 1],
            [['q' => '%'], ['100% Việt'], 1],
            [['q' => "' OR 1=1 -- "], [], 0],
            [['status' => 'ACTIVE'], ['C1', 'Công ty Sao Mai'], 2],
            [['status' => 'INACTIVE'], ['100% Việt'], 1],
            [['page' => '2', 'per_page' => '2'], ['Công ty Sao Mai'], 3],
        ] as [$query, $names, $total]) {
            $data = $this->send('GET', '/api/companies', query: $query)->payload['data'];
            self::assertSame($names, array_column($data['items'], 'company_name'), json_encode($query));
            self::assertSame($total, $data['total'], json_encode($query));
        }
        foreach ([['page' => '0'], ['per_page' => '101'], ['status' => 'x']] as $query) {
            self::assertSame(422, $this->send('GET', '/api/companies', query: $query)->status);
        }
    }

    public function testThePagesShowSafeText(): void
    {
        self::assertStringContainsString('/modules/companies.js', $this->send('GET', '/companies')->body);

        $data = $this->send('GET', '/api/companies/1')->payload['data'];
        self::assertSame(['u5@example.test'], array_column($data['supervisors'], 'email'));
        self::assertStringNotContainsString('password', (string) json_encode($data));
        self::assertStringContainsString('u5@example.test', $this->send('GET', '/companies/1')->body);

        self::$db->query("UPDATE companies SET company_name = '<b>x', website = 'javascript:alert(1)' WHERE company_id = 2");
        $page = $this->send('GET', '/companies/2')->body;
        self::assertStringContainsString('&lt;b&gt;x', $page);
        self::assertStringNotContainsString('<b>x', $page);
        self::assertStringNotContainsString('href="javascript:', $page);
    }

    public function testOnlyAdmin(): void
    {
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR, null] as $role) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            foreach ([
                ['GET', '/api/companies'], ['GET', '/api/companies/1'], ['POST', '/api/companies'],
                ['PUT', '/api/companies/2'], ['DELETE', '/api/companies/2'],
            ] as [$method, $path]) {
                $status = $this->send($method, $path, self::INPUT)->status;
                self::assertSame($role === null ? 401 : 403, $status, "$role $method $path");
            }
            foreach (['/companies', '/companies/1'] as $path) {
                self::assertSame($role === null ? 302 : 403, $this->send('GET', $path)->status, "$role $path");
            }
        }
        $this->assertNothingChanged();
    }

    private function assertNothingChanged(): void
    {
        self::assertSame(['100% Việt', 'C1'], self::column('SELECT company_name FROM companies ORDER BY 1'));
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
