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
use App\Repositories\StudentRepository;

/** The students API on the real schema (FR-03, BR-20). */
final class StudentTest extends SchemaTestCase
{
    private const INPUT = [
        'full_name' => 'Trần An', 'email' => 'an@example.test', 'phone' => '0900', 'account_status' => 'ACTIVE',
        'student_code' => 'SV100', 'program_id' => '1', 'cohort' => 'K22', 'internship_eligible' => true,
        'profile_note' => '',
    ];
    /** Student 3 as setUp() leaves it. */
    private const STUDENT_3 = ['email' => 'u3@example.test', 'student_code' => 'SV3'] + self::INPUT;

    private static string $configured;

    private Router $router;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // Student 2 is approved for position 1, which accepts only program 1. Student 3 has nothing.
        self::insertBaseRows();
        foreach ([2 => 1, 3 => 0] as $id => $active) {
            self::insert('academic_programs', [
                'program_id' => $id, 'program_code' => "P$id", 'program_name' => "Program $id", 'is_active' => $active,
            ]);
        }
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
        foreach (['notifications', 'company_proposals', 'student_profiles WHERE student_id > 2', 'users WHERE user_id > 5'] as $rows) {
            self::$db->query("DELETE FROM $rows");
        }
        self::$db->query("INSERT IGNORE INTO users (user_id, role, full_name, email, password_hash, created_at)
            VALUES (3, 'STUDENT', 'Test', 'u3@example.test', 'x', '2027-01-05 08:00:00')");
        self::$db->query("UPDATE users SET email = 'u3@example.test' WHERE user_id = 3");
        self::insert('student_profiles', [
            'student_id' => 3, 'student_code' => 'SV3', 'program_id' => 1, 'internship_eligible' => 1,
        ]);
        self::$db->query('UPDATE student_profiles SET program_id = 1 WHERE student_id = 2');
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
        $created = $this->send('POST', '/api/students', self::INPUT);
        self::assertSame(201, $created->status, $created->body);
        $student = $created->payload['data'];
        $id = $student['student_id'];
        self::assertSame(['SV100', 'P1', 'K22', true, null, 'ACTIVE', true], [
            $student['student_code'], $student['program_code'], $student['cohort'], $student['internship_eligible'],
            $student['profile_note'], $student['account_status'], $student['must_change_password'],
        ]);
        [$role, $company, $hash] = self::$db->query("SELECT role, company_id, password_hash FROM users WHERE user_id = $id")->fetch_row();
        self::assertSame(['STUDENT', null], [$role, $company]);
        self::assertTrue(password_verify($student['temporary_password'], $hash));

        $change = [
            'full_name' => 'Trần Bình', 'program_id' => 2, 'cohort' => '', 'internship_eligible' => false,
            'profile_note' => 'Thiếu tín chỉ', 'account_status' => 'LOCKED',
        ] + self::INPUT;
        self::assertSame(200, $this->send('PUT', "/api/students/$id", $change)->status);
        $response = $this->send('GET', "/api/students/$id");
        $read = $response->payload['data'];
        self::assertSame(['Trần Bình', 'P2', null, false, 'Thiếu tín chỉ', 'LOCKED'], [
            $read['full_name'], $read['program_code'], $read['cohort'], $read['internship_eligible'],
            $read['profile_note'], $read['account_status'],
        ]);
        self::assertStringNotContainsString('password_hash', $response->body);
        self::assertStringNotContainsString('temporary_password', $response->body);
        self::assertSame(200, $this->send('PUT', "/api/students/$id", $change)->status, 'saved again, no change');

        self::assertSame(200, $this->send('DELETE', "/api/students/$id")->status);
        self::assertSame(['0'], self::column("SELECT COUNT(*) FROM users WHERE user_id = $id"));
        // User 4 is a lecturer, not a student.
        foreach ([$id, 4] as $missing) {
            foreach (['GET', 'PUT', 'DELETE'] as $method) {
                self::assertSame(404, $this->send($method, "/api/students/$missing", self::INPUT)->status, $method);
            }
        }
    }

    public function testWrongInputIsRefused(): void
    {
        foreach ([
            'student_code' => ['', ' ', str_repeat('1', 31), null],
            // 3 is no longer used.
            'program_id' => ['', 'x', 99, 3],
            'cohort' => [str_repeat('K', 31)],
            'internship_eligible' => ['', 'yes', null],
            'profile_note' => [str_repeat('a', 2001)],
            'full_name' => ['', str_repeat('a', 151)],
            'email' => ['', 'abc'],
            'phone' => [str_repeat('1', 31)],
            'account_status' => ['', 'locked'],
        ] as $field => $values) {
            foreach ($values as $value) {
                $this->assertRefused(422, $field, 'POST', '/api/students', [$field => $value] + self::INPUT);
                $this->assertRefused(422, $field, 'PUT', '/api/students/3', [$field => $value] + self::STUDENT_3);
            }
        }
        $this->assertNothingChanged();
    }

    /** One transaction: a refused profile leaves no account behind, and a refused change leaves no half. */
    public function testTheCodeAndTheEmailAreUnique(): void
    {
        foreach (['student_code' => 'sv2', 'email' => 'U4@example.test'] as $field => $value) {
            $this->assertRefused(409, $field, 'POST', '/api/students', [$field => $value] + self::INPUT);
            $this->assertRefused(
                409,
                $field,
                'PUT',
                '/api/students/3',
                [$field => $value] + ['email' => 'new@example.test', 'student_code' => 'SV9'] + self::INPUT
            );
            $this->assertNothingChanged();
        }
    }

    /** BR-20: the role and the company cannot be chosen here. */
    public function testItIsAlwaysAStudent(): void
    {
        $student = $this->send('POST', '/api/students', ['role' => User::ADMIN, 'company_id' => 1] + self::INPUT);
        $id = $student->payload['data']['student_id'];
        self::assertSame(['STUDENT -'], self::column(
            "SELECT CONCAT(role, ' ', IFNULL(company_id, '-')) FROM users WHERE user_id = $id"
        ));
    }

    /** BR-13: an approved student stays in a program that the position accepts. */
    public function testTheProgramOfAnApprovedStudent(): void
    {
        $input = ['email' => 'u2@example.test', 'student_code' => 'SV2', 'program_id' => 2] + self::INPUT;
        $this->assertRefused(409, 'program_id', 'PUT', '/api/students/2', $input);
        $other = ['program_id' => 1, 'internship_eligible' => false] + $input;
        self::assertSame(200, $this->send('PUT', '/api/students/2', $other)->status, 'the rest can change');

        self::insert('position_programs', ['position_id' => 1, 'program_id' => 2]);
        self::assertSame(200, $this->send('PUT', '/api/students/2', $input)->status, 'the position accepts both');
        self::$db->query('DELETE FROM position_programs WHERE program_id = 2');
    }

    public function testAnOldProgramStaysWithItsStudents(): void
    {
        self::$db->query('UPDATE student_profiles SET program_id = 3 WHERE student_id = 3');
        self::assertSame(200, $this->send('PUT', '/api/students/3', ['program_id' => 3] + self::STUDENT_3)->status);
    }

    public function testAUsedStudentIsNotDeleted(): void
    {
        $listed = [];
        foreach (StudentRepository::REFERENCES as $table => $column) {
            $listed[] = "$table.$column";
        }
        self::assertSame($listed, self::column(
            "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'student_profiles' ORDER BY 1"
        ));

        $this->assertRefused(409, 'student_id', 'DELETE', '/api/students/2', []);
        self::insert('company_proposals', self::proposal(3));
        $this->assertRefused(409, 'student_id', 'DELETE', '/api/students/3', []);
        self::$db->query('DELETE FROM company_proposals');
        // Only the account is used: the profile must come back.
        self::insert('notifications', [
            'user_id' => 3, 'notification_type' => 'REMINDER', 'title' => 'T', 'message' => 'M', 'created_at' => '2027-01-05 08:00:00',
        ]);
        $this->assertRefused(409, 'student_id', 'DELETE', '/api/students/3', []);
        $this->assertNothingChanged();
        self::$db->query('DELETE FROM notifications');
        self::assertSame(200, $this->send('DELETE', '/api/students/3')->status);
    }

    public function testFiltersAndPaging(): void
    {
        self::$db->query("UPDATE users SET full_name = CONCAT('N', user_id), account_status = IF(user_id = 3, 'LOCKED', 'ACTIVE')");
        self::$db->query('UPDATE student_profiles SET internship_eligible = (student_id = 2), program_id = student_id - 1');
        foreach ([
            [[], [2, 3], 2],
            [['q' => 'sv3'], [3], 1],
            [['q' => 'N2'], [2], 1],
            [['q' => 'u3@'], [3], 1],
            [['q' => '%'], [], 0],
            [['program_id' => '2'], [3], 1],
            [['internship_eligible' => '1'], [2], 1],
            [['internship_eligible' => '0'], [3], 1],
            [['status' => 'LOCKED'], [3], 1],
            [['status' => 'ACTIVE', 'program_id' => '2'], [], 0],
            [['page' => '2', 'per_page' => '1'], [3], 2],
        ] as [$query, $ids, $total]) {
            $data = $this->send('GET', '/api/students', query: $query)->payload['data'];
            self::assertSame($ids, array_column($data['items'], 'student_id'), json_encode($query));
            self::assertSame($total, $data['total'], json_encode($query));
        }
        foreach ([['program_id' => 'x'], ['internship_eligible' => 'x'], ['status' => 'x'], ['per_page' => '101']] as $query) {
            self::assertSame(422, $this->send('GET', '/api/students', query: $query)->status);
        }
    }

    public function testOnlyAdmin(): void
    {
        self::assertStringContainsString('/modules/students.js', $this->send('GET', '/students')->body);
        foreach ([User::STUDENT, User::LECTURER, User::COMPANY_SUPERVISOR, null] as $role) {
            $role === null ? Auth::actAs(null) : self::actAs($role);
            foreach ([
                ['GET', '/api/students'], ['GET', '/api/students/3'], ['POST', '/api/students'],
                ['PUT', '/api/students/3'], ['DELETE', '/api/students/3'],
            ] as [$method, $path]) {
                $status = $this->send($method, $path, self::INPUT)->status;
                self::assertSame($role === null ? 401 : 403, $status, "$role $method $path");
            }
            self::assertSame($role === null ? 302 : 403, $this->send('GET', '/students')->status, (string) $role);
        }
        $this->assertNothingChanged();
    }

    /** @param array<string, mixed> $input */
    private function assertRefused(int $status, string $field, string $method, string $path, array $input): void
    {
        $response = $this->send($method, $path, $input);
        $case = "$method $path " . json_encode($input);
        self::assertSame($status, $response->status, $case);
        self::assertSame([$field], array_keys((array) $response->payload['errors']), $case);
    }

    private function assertNothingChanged(): void
    {
        self::assertSame(['5'], self::column('SELECT COUNT(*) FROM users'));
        self::assertSame(['2'], self::column('SELECT COUNT(*) FROM student_profiles'));
        self::assertSame(['u3@example.test SV3 1 1'], self::column(
            "SELECT CONCAT_WS(' ', email, student_code, program_id, internship_eligible)
            FROM users JOIN student_profiles ON student_id = user_id WHERE user_id = 3"
        ));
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
