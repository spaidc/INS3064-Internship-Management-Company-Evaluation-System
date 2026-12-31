<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Validator;
use App\Repositories\PositionRepository;
use App\Repositories\QuotaRepository;
use PDOException;

/** How many students a company takes in one semester, over all its positions (FR-29, BR-03). Admin only. */
final class QuotaService
{
    private const PER_PAGE = 20;
    private const MAX_PER_PAGE = 100;
    private const DUPLICATE_KEY = 1062;

    private readonly QuotaRepository $quotas;

    public function __construct()
    {
        $this->quotas = new QuotaRepository();
    }

    /**
     * @param array<string, string> $query company_id, semester_id, page, per_page
     * @return array{items: list<array<string, mixed>>, page: int, per_page: int, total: int}
     */
    public function search(array $query): array
    {
        $v = new Validator($query);
        $companyId = $v->id('company_id', required: false);
        $semesterId = $v->id('semester_id', required: false);
        $page = $v->int('page', 1, 1_000_000, required: false) ?? 1;
        $perPage = $v->int('per_page', 1, self::MAX_PER_PAGE, required: false) ?? self::PER_PAGE;
        $v->finish();

        return $this->quotas->search($companyId, $semesterId, $page, $perPage)
            + ['page' => $page, 'per_page' => $perPage];
    }

    /** @return array<string, mixed> */
    public function get(int $companyId, int $semesterId): array
    {
        return $this->quotas->find($companyId, $semesterId) ?? throw self::notFound();
    }

    /**
     * @param array<string, mixed> $input company_id, semester_id, max_interns, note
     * @return array<string, mixed> the new quota
     */
    public function create(array $input): array
    {
        $v = new Validator($input);
        $companyId = $v->id('company_id');
        $semesterId = $v->id('semester_id');
        [$maxInterns, $note] = self::limit($v);
        $positions = new PositionRepository();
        if ($companyId !== null && $positions->companyStatus($companyId) === null) {
            $v->error('company_id', 'Công ty không tồn tại.');
        }
        if ($semesterId !== null && $positions->semesterStatus($semesterId) === null) {
            $v->error('semester_id', 'Kỳ thực tập không tồn tại.');
        }
        $v->finish();

        Database::getInstance()->transaction(function () use ($companyId, $semesterId, $maxInterns, $note): void {
            // Insert before counting: it waits for approvals that already saw "no quota",
            // and the lock order stays quota, positions, applications.
            try {
                $this->quotas->insert($companyId, $semesterId, $maxInterns, $note);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== self::DUPLICATE_KEY) {
                    throw $e;
                }
                throw new HttpException(
                    409,
                    'Công ty đã có chỉ tiêu trong kỳ này. Hãy sửa chỉ tiêu hiện có.',
                    ['semester_id' => 'DUPLICATE']
                );
            }
            $this->checkApproved($companyId, $semesterId, $maxInterns);
        });

        return $this->get($companyId, $semesterId);
    }

    /**
     * @param array<string, mixed> $input max_interns, note
     * @return array<string, mixed> the quota after the change
     */
    public function update(int $companyId, int $semesterId, array $input): array
    {
        $v = new Validator($input);
        [$maxInterns, $note] = self::limit($v);
        $v->finish();

        Database::getInstance()->transaction(function () use ($companyId, $semesterId, $maxInterns, $note): void {
            $this->quotas->lock($companyId, $semesterId) ?? throw self::notFound();
            $this->checkApproved($companyId, $semesterId, $maxInterns);
            $this->quotas->update($companyId, $semesterId, $maxInterns, $note);
        });

        return $this->get($companyId, $semesterId);
    }

    /** Afterwards only the capacity of each position applies (spec 9.2). */
    public function delete(int $companyId, int $semesterId): void
    {
        Database::getInstance()->transaction(function () use ($companyId, $semesterId): void {
            $this->quotas->lock($companyId, $semesterId) ?? throw self::notFound();
            $this->quotas->delete($companyId, $semesterId);
        });
    }

    /** @return array{?int, ?string} max_interns and note; 0 means that the company takes nobody */
    private static function limit(Validator $v): array
    {
        return [$v->int('max_interns', 0, 10_000), $v->text('note', 255, required: false)];
    }

    private function checkApproved(int $companyId, int $semesterId, int $maxInterns): void
    {
        $approved = $this->quotas->lockApprovedCount($companyId, $semesterId);
        if ($maxInterns < $approved) {
            throw new HttpException(
                409,
                "Chỉ tiêu không được thấp hơn số sinh viên đã duyệt ($approved).",
                ['max_interns' => 'BELOW_APPROVED']
            );
        }
    }

    private static function notFound(): NotFoundException
    {
        return new NotFoundException('Công ty chưa có chỉ tiêu trong kỳ này.');
    }
}
