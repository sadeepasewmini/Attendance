<?php

namespace App\Services;

class AvatarService
{
    /**
     * Curated modern color pairs for smooth gradients [startColor, endColor].
     *
     * @var array<int, array{0: string, 1: string}>
     */
    protected static array $gradients = [
        ['#6366f1', '#4338ca'], // Indigo
        ['#0284c7', '#0369a1'], // Sky
        ['#10b981', '#047857'], // Emerald
        ['#8b5cf6', '#6d28d9'], // Violet
        ['#f59e0b', '#d97706'], // Amber
        ['#f43f5e', '#be123c'], // Rose
        ['#14b8a6', '#0f766e'], // Teal
        ['#3b82f6', '#1d4ed8'], // Blue
        ['#d946ef', '#a21caf'], // Fuchsia
        ['#06b6d4', '#0e7490'], // Cyan
    ];

    /**
     * Generate an inline SVG Data URI for an avatar with initials.
     */
    public static function createSvgDataUri(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            $initials = '?';
            $colors = static::$gradients[0];
        } else {
            $words = preg_split('/\s+/', $name) ?: [];
            if (count($words) >= 2) {
                $first = mb_substr($words[0], 0, 1);
                $last = mb_substr(end($words), 0, 1);
                $initials = mb_strtoupper($first.$last);
            } else {
                $initials = mb_strtoupper(mb_substr($name, 0, 1));
            }

            if ($initials === '') {
                $initials = '?';
            }

            $hash = abs(crc32($name));
            $colors = static::$gradients[$hash % count(static::$gradients)];
        }

        $gradId = 'grad_'.substr(md5($name), 0, 8);
        $fontSize = mb_strlen($initials) > 1 ? 38 : 44;

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100%" height="100%">'
            .'<defs>'
            .'<linearGradient id="'.$gradId.'" x1="0%" y1="0%" x2="100%" y2="100%">'
            .'<stop offset="0%" stop-color="'.$colors[0].'"/>'
            .'<stop offset="100%" stop-color="'.$colors[1].'"/>'
            .'</linearGradient>'
            .'</defs>'
            .'<rect width="100" height="100" fill="url(#'.$gradId.')"/>'
            .'<text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" '
            .'fill="#ffffff" font-family="-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif" '
            .'font-size="'.$fontSize.'" font-weight="700" letter-spacing="1">'
            .htmlspecialchars($initials, ENT_QUOTES, 'UTF-8')
            .'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
