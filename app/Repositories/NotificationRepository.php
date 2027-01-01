<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Clock;
use App\Core\Database;
use PDOException;

/**
 * notifications table and read-only lookups for NotificationListener.
 * All SQL uses prepared statements and Clock::now() for timestamps.
 */
final class NotificationRepository
{
    public const TYPES = [
        'APPLICATION',
        'PROPOSAL',
        'ASSIGNMENT',
        'JOURNAL',
        'REMINDER',
        'RISK',
        'GRADE',
        'ANNOUNCEMENT',
    ];

    private readonly Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(
        int $userId,
        string $title,
        string $message,
        string $notificationType,
        ?string $relatedUrl = null,
        ?string $dedupeKey = null,
    ): int {
        $this->db->query(
            'INSERT INTO notifications
                (user_id, title, message, notification_type, related_url, dedupe_key, is_read, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?)',
            [
                $userId,
                self::truncate($title, 200),
                $message,
                $notificationType,
                $relatedUrl !== null ? self::truncate($relatedUrl, 255) : null,
                $dedupeKey !== null ? self::truncate($dedupeKey, 100) : null,
                Clock::now()->format('Y-m-d H:i:s'),
            ]
        );

        return (int) $this->db->pdo()->lastInsertId();
    }

    /**
     * Inserts a reminder notification only if (user_id, dedupe_key) does not already exist (BR-18).
     * Returns the new notification_id, or null when the reminder already exists.
     */
    public function createDeduplicated(
        int $userId,
        string $title,
        string $message,
        string $notificationType,
        string $dedupeKey,
        ?string $relatedUrl = null,
    ): ?int {
        try {
            return $this->create($userId, $title, $message, $notificationType, $relatedUrl, $dedupeKey);
        } catch (PDOException $e) {
            if (Database::isDuplicate($e)) {
                return null;
            }
            throw $e;
        }
    }

    /** @return array<string, mixed>|null */
    public function find(int $notificationId): ?array
    {
        $row = $this->db->query(
            'SELECT notification_id, user_id, title, message, notification_type, related_url, dedupe_key, is_read, created_at
             FROM notifications
             WHERE notification_id = ?',
            [$notificationId]
        )->fetch();

        return $row === false ? null : self::toNotification($row);
    }

    /**
     * One page of notifications for a single user, newest first.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchForUser(
        int $userId,
        ?string $q,
        ?bool $isRead,
        ?string $type,
        int $page,
        int $perPage,
    ): array {
        $where = ['user_id = ?'];
        $values = [$userId];

        if ($q !== null) {
            $where[] = '(title LIKE ? OR message LIKE ?)';
            $like = '%' . addcslashes($q, '\\%_') . '%';
            array_push($values, $like, $like);
        }
        if ($isRead !== null) {
            $where[] = 'is_read = ?';
            $values[] = $isRead;
        }
        if ($type !== null) {
            $where[] = 'notification_type = ?';
            $values[] = $type;
        }

        $condition = 'FROM notifications WHERE ' . implode(' AND ', $where);
        $total = (int) $this->db->query("SELECT COUNT(*) $condition", $values)->fetchColumn();
        $rows = $this->db->query(
            "SELECT notification_id, user_id, title, message, notification_type, related_url, dedupe_key, is_read, created_at
             $condition
             ORDER BY created_at DESC, notification_id DESC
             LIMIT ? OFFSET ?",
            [...$values, $perPage, ($page - 1) * $perPage]
        )->fetchAll();

        return [
            'items' => array_map(self::toNotification(...), $rows),
            'total' => $total,
        ];
    }

    public function countUnread(int $userId): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        )->fetchColumn();
    }

    public function markRead(int $notificationId): void
    {
        $this->db->query(
            'UPDATE notifications SET is_read = 1 WHERE notification_id = ?',
            [$notificationId]
        );
    }

    public function markAllRead(int $userId): int
    {
        return $this->db->query(
            'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0',
            [$userId]
        )->rowCount();
    }

    public function delete(int $notificationId): void
    {
        $this->db->query(
            'DELETE FROM notifications WHERE notification_id = ?',
            [$notificationId]
        );
    }

    /** @return array<string, mixed>|null */
    public function findPositionContext(int $positionId): ?array
    {
        $row = $this->db->query(
            'SELECT p.position_id, p.title AS position_title, c.company_name, s.semester_name
             FROM internship_positions p
             JOIN companies c ON c.company_id = p.company_id
             JOIN semesters s ON s.semester_id = p.semester_id
             WHERE p.position_id = ?',
            [$positionId]
        )->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Students still PENDING on one position (for PositionFilled, scope = POSITION).
     *
     * @return list<array<string, mixed>>
     */
    public function findPendingByPosition(int $positionId): array
    {
        return $this->db->query(
            'SELECT a.application_id, a.student_id, p.title AS position_title, c.company_name, s.semester_name
             FROM internship_applications a
             JOIN internship_positions p ON p.position_id = a.position_id
             JOIN companies c ON c.company_id = p.company_id
             JOIN semesters s ON s.semester_id = p.semester_id
             WHERE a.position_id = ? AND a.status = ?
             ORDER BY a.application_id',
            [$positionId, 'PENDING']
        )->fetchAll();
    }

    /**
     * Students still PENDING on any position of one company in one semester (PositionFilled, scope = COMPANY).
     *
     * @return list<array<string, mixed>>
     */
    public function findPendingByCompanySemester(int $companyId, int $semesterId): array
    {
        return $this->db->query(
            'SELECT a.application_id, a.student_id, p.title AS position_title, c.company_name, s.semester_name
             FROM internship_applications a
             JOIN internship_positions p ON p.position_id = a.position_id
             JOIN companies c ON c.company_id = p.company_id
             JOIN semesters s ON s.semester_id = p.semester_id
             WHERE p.company_id = ? AND p.semester_id = ? AND a.status = ?
             ORDER BY a.application_id',
            [$companyId, $semesterId, 'PENDING']
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findAssignmentContext(int $assignmentId): ?array
    {
        $row = $this->db->query(
            'SELECT asn.assignment_id, asn.actual_start_date, asn.actual_end_date,
                    su.full_name AS student_name, sp.student_code,
                    lu.full_name AS lecturer_name,
                    cu.full_name AS supervisor_name,
                    p.title AS position_title, c.company_name,
                    s.semester_name, s.internship_end_date, s.revision_due_days
             FROM internship_assignments asn
             JOIN internship_applications app ON app.application_id = asn.application_id
             JOIN student_profiles sp ON sp.student_id = app.student_id
             JOIN users su ON su.user_id = sp.student_id
             JOIN users lu ON lu.user_id = asn.lecturer_id
             JOIN users cu ON cu.user_id = asn.company_supervisor_id
             JOIN internship_positions p ON p.position_id = app.position_id
             JOIN companies c ON c.company_id = p.company_id
             JOIN semesters s ON s.semester_id = p.semester_id
             WHERE asn.assignment_id = ?',
            [$assignmentId]
        )->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findProposalContext(int $proposalId): ?array
    {
        $row = $this->db->query(
            'SELECT cp.proposal_id, cp.proposed_company_name, cp.position_title, s.semester_name
             FROM company_proposals cp
             JOIN semesters s ON s.semester_id = cp.semester_id
             WHERE cp.proposal_id = ?',
            [$proposalId]
        )->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public function findJournalReviewContext(int $assignmentId, int $reviewerId): ?array
    {
        $row = $this->db->query(
            'SELECT u.full_name AS reviewer_name, s.revision_due_days
             FROM internship_assignments asn
             JOIN internship_applications app ON app.application_id = asn.application_id
             JOIN internship_positions p ON p.position_id = app.position_id
             JOIN semesters s ON s.semester_id = p.semester_id
             JOIN users u ON u.user_id = ?
             WHERE asn.assignment_id = ?',
            [$reviewerId, $assignmentId]
        )->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<int> */
    public function findActiveUserIdsByRole(string $targetRole): array
    {
        if ($targetRole === 'ALL') {
            $rows = $this->db->query(
                'SELECT user_id FROM users WHERE account_status = ? ORDER BY user_id',
                ['ACTIVE']
            )->fetchAll();
        } else {
            $rows = $this->db->query(
                'SELECT user_id FROM users WHERE account_status = ? AND role = ? ORDER BY user_id',
                ['ACTIVE', $targetRole]
            )->fetchAll();
        }

        return array_map(static fn (array $row): int => (int) $row['user_id'], $rows);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function toNotification(array $row): array
    {
        return [
            'notification_id' => (int) $row['notification_id'],
            'user_id' => (int) $row['user_id'],
            'title' => (string) $row['title'],
            'message' => (string) $row['message'],
            'notification_type' => (string) $row['notification_type'],
            'related_url' => $row['related_url'] !== null ? (string) $row['related_url'] : null,
            'dedupe_key' => $row['dedupe_key'] !== null ? (string) $row['dedupe_key'] : null,
            'is_read' => (bool) $row['is_read'],
            'created_at' => (string) $row['created_at'],
        ];
    }

    private static function truncate(string $value, int $maxLength): string
    {
        return mb_strlen($value, 'UTF-8') > $maxLength
            ? mb_substr($value, 0, $maxLength, 'UTF-8')
            : $value;
    }
}
