<?php

declare(strict_types=1);

namespace App\Core;

/** Renders the templates in app/Views. */
final class View
{
    /**
     * Each key of $data becomes a variable in the template and in the layout.
     * The layout prints the page with <?= $content ?>.
     *
     * @param string $template path in app/Views without .php, for example "positions/index"
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $html = self::capture($template, $data);

        return $layout === null ? $html : self::capture($layout, ['content' => $html] + $data);
    }

    /** Escapes a value for HTML. Use it for everything a template prints. */
    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $__data */
    private static function capture(string $__template, array $__data): string
    {
        $__level = ob_get_level();
        ob_start();
        try {
            extract($__data, EXTR_SKIP);
            require dirname(__DIR__) . "/Views/$__template.php";

            return (string) ob_get_clean();
        } finally {
            // After an error, throw away the half-finished page.
            while (ob_get_level() > $__level) {
                ob_end_clean();
            }
        }
    }
}
