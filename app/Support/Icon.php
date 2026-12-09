<?php

namespace App\Support;

/**
 * Lucide icons (same set and version as the mock: lucide 0.460.0), rendered as inline SVG on the server
 * so Livewire updates never lose them. Files live in resources/svg/lucide.
 */
class Icon
{
    private static array $cache = [];

    public static function svg(string $name): string
    {
        if (! isset(self::$cache[$name])) {
            $file = resource_path("svg/lucide/{$name}.svg");
            $svg = is_file($file) ? file_get_contents($file) : '';
            $svg = preg_replace('/<!--.*?-->\s*/s', '', $svg);
            self::$cache[$name] = trim(preg_replace('/\s+/', ' ', $svg));
        }

        return self::$cache[$name];
    }

    /** Icons the browser script needs (toasts, sidebar toggle, sign out box). */
    public static function forJs(): array
    {
        return collect(['check', 'x', 'info', 'log-out', 'panel-left-open', 'panel-left-close', 'circle-alert', 'loader-circle', 'key-round', 'hand', 'image-down', 'download', 'loader',
            'clipboard-check', 'circle-check', 'flag', 'undo-2', 'bell', 'calendar-clock', 'chevron-right'])
            ->mapWithKeys(fn ($n) => [$n => self::svg($n)])->all();
    }
}
