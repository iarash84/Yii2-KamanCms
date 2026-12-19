<?php

declare(strict_types=1);

namespace Kaman\Yii3\Content;

/**
 * Small limited replacement for the legacy inline SVG icon widget used in public views.
 * Paths must stay identical to frontend/widgets/Icon.php for the migrated public surface.
 */
final class PublicIcon
{
    private const PATHS = [
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'search' => 'm21 21-4.4-4.4m2.4-5.1a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z',
        'sun' => 'M12 4V2m0 20v-2m8-8h2M2 12h2m13.7-5.7 1.4-1.4M4.9 19.1l1.4-1.4m11.4 0 1.4 1.4M4.9 4.9l1.4 1.4M12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z',
        'moon' => 'M20 15a8 8 0 0 1-11-11 9 9 0 1 0 11 11Z',
        'settings' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.4-3.5a7.6 7.6 0 0 0-.1-1l2-1.6-2-3.4-2.4 1a8 8 0 0 0-1.8-1L14.8 3h-4l-.4 2.8a8 8 0 0 0-1.8 1L6.2 6l-2 3.4 2 1.6a7.6 7.6 0 0 0 0 2l-2 1.6 2 3.4 2.4-1a8 8 0 0 0 1.8 1l.4 3h4l.4-3a8 8 0 0 0 1.8-1l2.4 1 2-3.4-2-1.6a7.6 7.6 0 0 0 .1-1Z',
        'check' => 'm5 12 4 4L19 6',
        'upload' => 'm6 8 6-6 6 6m-6-6v14M5 21h14',
        'activity' => 'M3 12h4l2-7 4 14 2-7h6',
        'arrow-up' => 'm6 10 6-6 6 6M12 4v16',
        'chevron-down' => 'm6 9 6 6 6-6',
        'chevron-left' => 'm15 18-6-6 6-6',
        'chevron-right' => 'm9 18 6-6-6-6',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.9m-2-12a4 4 0 0 1 0 7.8',
        'edit' => 'm4 16.5-.5 4 4-.5L19 8.5 15.5 5 4 16.5ZM14 6.5l3.5 3.5M13 20h8',
        'delete' => 'M4 7h16M9 7V4h6v3m3 0-1 14H7L6 7m4 4v6m4-6v6',
        'briefcase' => 'M3 7h18v13H3V7Zm5 0V4h8v3m-13 5h18',
        'external' => 'M14 3h7v7m0-7-10 10m8 0v7H4V5h7',
        'plus' => 'M12 5v14M5 12h14',
    ];

    public static function show(string $name): string
    {
        $path = self::PATHS[$name] ?? self::PATHS['menu'];
        return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"'
            . ' stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . '<path d="' . $path . '"/></svg>';
    }
}
