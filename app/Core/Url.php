<?php

declare(strict_types=1);

namespace App\Core;

/** The project runs in a subfolder such as /internship, so links cannot simply start with "/". */
final class Url
{
    /** The folder in the address, for example "/internship", or "" at the top of the site. */
    public static function base(): string
    {
        $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/.');
        if (!str_ends_with($folder, '/public')) {
            return $folder;
        }
        // The .htaccess file in the project folder hides /public from the address.
        $path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0]);
        if ($path === $folder || str_starts_with($path, $folder . '/')) {
            return $folder;
        }

        return substr($folder, 0, -strlen('/public'));
    }

    /** Url::to('/assets/css/app.css') gives "/internship/assets/css/app.css". */
    public static function to(string $path): string
    {
        return str_replace('%2F', '/', rawurlencode(self::base())) . $path;
    }
}
