<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Clock;
use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Repositories\CompanyRepository;
use PDOException;

/** Companies that the school accepts (FR-05, BR-22). */
final class CompanyService
{
    private const STATUSES = ['ACTIVE', 'INACTIVE'];
    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;

    private readonly CompanyRepository $companies;

    public function __construct()
    {
        $this->companies = new CompanyRepository();
    }

    /**
     * @param array<string, string> $query q, status, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(array $query): array
    {
        $v = new Validator($query);
        $q = $v->text('q', 200, required: false);
        $status = $v->oneOf('status', self::STATUSES, required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        return $this->companies->search($q, $status, $page, $perPage) + ['page' => $page, 'per_page' => $perPage];
    }

    /** @return array<string, mixed> the company, with its supervisor accounts in "supervisors" */
    public function get(int $id): array
    {
        $company = $this->companies->find($id) ?? throw self::notFound();

        return $company + ['supervisors' => $this->companies->supervisors($id)];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> the new company
     */
    public function create(array $input): array
    {
        [$data, $confirmed] = self::validate($input);
        $id = Database::getInstance()->transaction(function () use ($data, $confirmed): int {
            $id = self::refuseDuplicate(
                fn (): int => $this->companies->insert($data, Clock::now()->format('Y-m-d H:i:s'))
            );
            if (!$confirmed) {
                $this->warnSameName($data['company_name'], $id);
            }

            return $id;
        });

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input every field, not only the changed ones
     * @return array<string, mixed> the company after the change
     */
    public function update(int $id, array $input): array
    {
        $this->companies->find($id) ?? throw self::notFound();
        [$data, $confirmed] = self::validate($input);
        Database::getInstance()->transaction(function () use ($id, $data, $confirmed): void {
            $old = $this->companies->lock($id) ?? throw self::notFound();
            self::refuseDuplicate(fn () => $this->companies->update($id, $data));
            // Admin already accepted the old name, so changing only a phone number asks nothing.
            if (!$confirmed && $data['company_name'] !== $old['company_name']) {
                $this->warnSameName($data['company_name'], $id);
            }
        });

        return $this->get($id);
    }

    /** Only a company that nothing refers to; otherwise Admin deactivates it (spec 9.2). */
    public function delete(int $id): void
    {
        // The lock stops a position or an account from getting the company between the check and the delete.
        Database::getInstance()->transaction(function () use ($id): void {
            $this->companies->lock($id) ?? throw self::notFound();
            if ($this->companies->isUsed($id)) {
                throw new HttpException(
                    409,
                    'Công ty đã có vị trí, chỉ tiêu hoặc tài khoản người hướng dẫn nên không xóa được. '
                        . 'Hãy chuyển sang ngừng hợp tác.',
                    ['company_id' => 'IN_USE']
                );
            }
            $this->companies->delete($id);
        });
    }

    /**
     * @param array<string, mixed> $input
     * @return array{array<string, ?string>, bool} the columns, and whether Admin accepts a name that is already used
     */
    private static function validate(array $input): array
    {
        $v = new Validator($input + ['confirm_same_name' => false]);
        $data = [
            'company_name' => $v->text('company_name', 200),
            'tax_code' => $v->text('tax_code', 30, required: false),
            'contact_email' => $v->email('contact_email', required: false),
            'contact_phone' => $v->text('contact_phone', 30, required: false),
            'industry' => $v->text('industry', 150, required: false),
            'website' => $v->url('website', required: false),
            'address' => $v->text('address', 255, required: false),
            'description' => $v->text('description', 5000, required: false),
            'status' => $v->oneOf('status', self::STATUSES),
        ];
        $confirmed = $v->bool('confirm_same_name');
        $v->finish();

        // "0101 601 092" and "0101601092" are one tax code, and UNIQUE would not see that.
        if ($data['tax_code'] !== null) {
            $data['tax_code'] = preg_replace('/\s+/u', '', $data['tax_code']);
        }

        return [$data, (bool) $confirmed];
    }

    /**
     * BR-22: two different companies may have the same name, so Admin decides. Throwing undoes the save.
     * This runs after the save, so that a tax code that is already used is reported first.
     */
    private function warnSameName(string $name, int $id): void
    {
        $other = $this->companies->findSameName($name, $id);
        if ($other !== null) {
            $taxCode = $other['tax_code'] === null ? 'không có mã số thuế' : 'mã số thuế ' . $other['tax_code'];
            throw new HttpException(
                409,
                "Đã có công ty cùng tên: {$other['company_name']} ($taxCode).",
                ['company_name' => 'SAME_NAME']
            );
        }
    }

    /**
     * The UNIQUE key decides, because two people could pass a check with SELECT at the same time.
     *
     * @template T
     * @param callable(): T $save
     * @return T
     */
    private static function refuseDuplicate(callable $save): mixed
    {
        try {
            return $save();
        } catch (PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            throw new HttpException(409, 'Mã số thuế đã thuộc về một công ty khác.', ['tax_code' => 'DUPLICATE'], $e);
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Không tìm thấy công ty.');
    }
}
