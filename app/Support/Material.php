<?php

namespace App\Support;

/** The "Material" text of a task: links and notes, one per line. Shown escaped, with web addresses made clickable. */
class Material
{
    public const MAX = 1000;

    public static function html(?string $text): string
    {
        $safe = e((string) $text);
        $safe = preg_replace_callback('~https?://[^\s<]+~i', fn ($m) => '<a class="link" href="'.$m[0].'" target="_blank" rel="noopener noreferrer">'.$m[0].'</a>', $safe);

        return nl2br($safe);
    }
}
