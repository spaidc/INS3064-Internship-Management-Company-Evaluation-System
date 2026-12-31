<?php

declare(strict_types=1);

use App\Models\User;

/**
 * Navigation menu groups for each user role (FR-02).
 * Each member updates only their own module links inside the matching role block.
 *
 * Returns a list of groups:
 *   [['label' => string, 'items' => [['label' => string, 'path' => string, 'icon' => string], ...]], ...]
 */
return static function (string $role): array {
    return match ($role) {
        User::ADMIN => [
            [
                'label' => 'Tổng quan',
                'items' => [
                    // M4
                    ['label' => 'Dashboard', 'path' => '/', 'icon' => 'bi-grid'],
                    // M3
                    ['label' => 'Thông báo', 'path' => '/notifications', 'icon' => 'bi-bell'],
                    ['label' => 'Thông báo chung', 'path' => '/announcements', 'icon' => 'bi-megaphone'],
                ],
            ],
            [
                'label' => 'Danh mục nền',
                'items' => [
                    // M1
                    ['label' => 'Tài khoản', 'path' => '/users', 'icon' => 'bi-people'],
                    ['label' => 'Chương trình học', 'path' => '/programs', 'icon' => 'bi-book'],
                    // M4
                    ['label' => 'Kỳ thực tập', 'path' => '/semesters', 'icon' => 'bi-calendar3'],
                    // M1
                    ['label' => 'Sinh viên', 'path' => '/students', 'icon' => 'bi-mortarboard'],
                    ['label' => 'Doanh nghiệp', 'path' => '/companies', 'icon' => 'bi-building'],
                ],
            ],
            [
                'label' => 'Quy trình thực tập',
                'items' => [
                    // M2
                    ['label' => 'Vị trí thực tập', 'path' => '/positions', 'icon' => 'bi-briefcase'],
                    // M1
                    ['label' => 'Duyệt đề xuất', 'path' => '/proposals', 'icon' => 'bi-file-earmark-plus'],
                    // M2
                    ['label' => 'Đơn đăng ký', 'path' => '/applications', 'icon' => 'bi-file-earmark-text'],
                    ['label' => 'Phân công hướng dẫn', 'path' => '/assignments', 'icon' => 'bi-person-check'],
                    // M3
                    ['label' => 'Sinh viên có nguy cơ', 'path' => '/compliance/at-risk', 'icon' => 'bi-exclamation-triangle'],
                ],
            ],
            [
                'label' => 'Đánh giá & Báo cáo',
                'items' => [
                    // M4
                    ['label' => 'Phiếu đánh giá', 'path' => '/evaluations', 'icon' => 'bi-clipboard-check'],
                    ['label' => 'Bảng điểm cuối kỳ', 'path' => '/final-grades', 'icon' => 'bi-bar-chart-line'],
                    ['label' => 'Xuất báo cáo', 'path' => '/reports', 'icon' => 'bi-file-earmark-arrow-down'],
                ],
            ],
        ],

        User::STUDENT => [
            [
                'label' => 'Tổng quan',
                'items' => [
                    // M4
                    ['label' => 'Dashboard', 'path' => '/', 'icon' => 'bi-grid'],
                    // M3
                    ['label' => 'Thông báo', 'path' => '/notifications', 'icon' => 'bi-bell'],
                ],
            ],
            [
                'label' => 'Đăng ký thực tập',
                'items' => [
                    // M2
                    ['label' => 'Vị trí thực tập', 'path' => '/positions', 'icon' => 'bi-briefcase'],
                    ['label' => 'Đơn của tôi', 'path' => '/applications', 'icon' => 'bi-file-earmark-text'],
                    // M1
                    ['label' => 'Đề xuất công ty', 'path' => '/proposals', 'icon' => 'bi-file-earmark-plus'],
                ],
            ],
            [
                'label' => 'Quá trình & Kết quả',
                'items' => [
                    // M3
                    ['label' => 'Nhật ký tuần', 'path' => '/journals', 'icon' => 'bi-journal-text'],
                    // M4
                    ['label' => 'Kết quả cuối kỳ', 'path' => '/my-result', 'icon' => 'bi-bar-chart-line'],
                ],
            ],
        ],

        User::LECTURER => [
            [
                'label' => 'Tổng quan',
                'items' => [
                    // M4
                    ['label' => 'Dashboard', 'path' => '/', 'icon' => 'bi-grid'],
                    // M3
                    ['label' => 'Thông báo', 'path' => '/notifications', 'icon' => 'bi-bell'],
                ],
            ],
            [
                'label' => 'Hướng dẫn & Đánh giá',
                'items' => [
                    // M2
                    ['label' => 'Sinh viên phụ trách', 'path' => '/assignments', 'icon' => 'bi-person-check'],
                    // M3
                    ['label' => 'Duyệt nhật ký', 'path' => '/journals', 'icon' => 'bi-journal-text'],
                    ['label' => 'Sinh viên có nguy cơ', 'path' => '/compliance/at-risk', 'icon' => 'bi-exclamation-triangle'],
                    // M4
                    ['label' => 'Chấm điểm sinh viên', 'path' => '/lecturer-evaluations', 'icon' => 'bi-clipboard-check'],
                ],
            ],
        ],

        User::COMPANY_SUPERVISOR => [
            [
                'label' => 'Tổng quan',
                'items' => [
                    // M4
                    ['label' => 'Dashboard', 'path' => '/', 'icon' => 'bi-grid'],
                    // M3
                    ['label' => 'Thông báo', 'path' => '/notifications', 'icon' => 'bi-bell'],
                ],
            ],
            [
                'label' => 'Thực tập sinh',
                'items' => [
                    // M2
                    ['label' => 'Sinh viên hướng dẫn', 'path' => '/assignments', 'icon' => 'bi-people'],
                    // M4
                    ['label' => 'Chấm điểm doanh nghiệp', 'path' => '/company-evaluations', 'icon' => 'bi-clipboard-check'],
                ],
            ],
        ],

        default => [],
    };
};
