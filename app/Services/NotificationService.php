<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\NotFoundException;
use App\Models\User;
use App\Repositories\NotificationRepository;

/**
 * In-app notifications for the logged-in user (FR-19, BR-12).
 * Users may only read, mark as read, or delete their own notifications.
 */
final class NotificationService
{
    private readonly NotificationRepository $notifications;

    public function __construct(?NotificationRepository $notifications = null)
    {
        $this->notifications = $notifications ?? new NotificationRepository();
    }

    /**
     * @param array<string, ?string> $query
     * @return array<string, mixed>
     */
    public function search(User $user, array $query): array
    {
        $errors = [];

        $q = isset($query['q']) ? trim($query['q']) : '';
        $q = $q === '' ? null : $q;

        $isRead = null;
        $rawRead = isset($query['is_read']) ? trim($query['is_read']) : '';
        if ($rawRead !== '') {
            if ($rawRead === '0' || $rawRead === '1') {
                $isRead = $rawRead === '1';
            } else {
                $errors['is_read'] = 'Trạng thái đọc chỉ nhận 0 hoặc 1.';
            }
        }

        $type = null;
        $rawType = isset($query['type']) ? strtoupper(trim($query['type'])) : '';
        if ($rawType !== '') {
            if (in_array($rawType, NotificationRepository::TYPES, true)) {
                $type = $rawType;
            } else {
                $errors['type'] = 'Loại thông báo không hợp lệ.';
            }
        }

        $page = $this->parsePositiveInt($query['page'] ?? null, 1, 1, 10000, 'page', $errors);
        $perPage = $this->parsePositiveInt($query['per_page'] ?? null, 15, 1, 100, 'per_page', $errors);

        if ($errors !== []) {
            throw new HttpException(422, 'Tham số lọc thông báo không hợp lệ.', $errors);
        }

        $result = $this->notifications->searchForUser($user->id, $q, $isRead, $type, $page, $perPage);

        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'unread_count' => $this->notifications->countUnread($user->id),
        ];
    }

    /** @return array{unread_count: int} */
    public function unreadCount(User $user): array
    {
        return ['unread_count' => $this->notifications->countUnread($user->id)];
    }

    /** @return array<string, mixed> */
    public function markRead(User $user, int $notificationId): array
    {
        $row = $this->findOwned($user, $notificationId);
        if (!$row['is_read']) {
            $this->notifications->markRead($notificationId);
            $row['is_read'] = true;
        }

        return [
            'notification' => $row,
            'unread_count' => $this->notifications->countUnread($user->id),
        ];
    }

    /** @return array{updated: int, unread_count: int} */
    public function markAllRead(User $user): array
    {
        $updated = $this->notifications->markAllRead($user->id);

        return [
            'updated' => $updated,
            'unread_count' => 0,
        ];
    }

    /** @return array{unread_count: int} */
    public function delete(User $user, int $notificationId): array
    {
        $this->findOwned($user, $notificationId);
        $this->notifications->delete($notificationId);

        return ['unread_count' => $this->notifications->countUnread($user->id)];
    }

    /**
     * Enforces BR-12 ownership: 404 when missing, 403 when owned by another user.
     *
     * @return array<string, mixed>
     */
    private function findOwned(User $user, int $notificationId): array
    {
        $row = $this->notifications->find($notificationId);
        if ($row === null) {
            throw new NotFoundException('Không tìm thấy thông báo.');
        }
        if ((int) $row['user_id'] !== $user->id) {
            throw new ForbiddenException('Bạn không có quyền thao tác thông báo của người khác.');
        }

        return $row;
    }

    /** @param array<string, string> $errors */
    private function parsePositiveInt(
        ?string $raw,
        int $default,
        int $min,
        int $max,
        string $field,
        array &$errors,
    ): int {
        $text = trim((string) $raw);
        if ($text === '') {
            return $default;
        }
        if (!ctype_digit($text)) {
            $errors[$field] = 'Giá trị phải là số nguyên dương.';
            return $default;
        }
        $value = (int) $text;
        if ($value < $min || $value > $max) {
            $errors[$field] = "Giá trị phải nằm trong khoảng {$min}–{$max}.";
            return $default;
        }

        return $value;
    }
}
