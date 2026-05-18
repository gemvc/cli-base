<?php

declare(strict_types=1);

namespace Gemvc\CLI;

/**
 * Builds colored CLI line strings (borders, rules, padded box rows).
 * Returns strings only; callers echo or buffer output.
 */
final class CliLine
{
    public static function stripAnsi(string $text): string
    {
        return preg_replace('/\033\[[0-9;]*m/', '', $text) ?? $text;
    }

    public static function displayWidth(string $text): int
    {
        return mb_strwidth(self::stripAnsi($text), 'UTF-8');
    }

    /**
     * @param array<string> $lines
     */
    public static function computeBoxWidth(string $title, array $lines, int $minWidth = 50): int
    {
        $maxLength = 0;
        foreach ($lines as $line) {
            $maxLength = max($maxLength, self::displayWidth($line));
        }

        $titleLength = self::displayWidth($title);

        return max($minWidth, max($maxLength, $titleLength + 10) + 4);
    }

    public static function horizontal(int $length, CliColor $color): string
    {
        if ($length < 0) {
            $length = 0;
        }

        return self::colorize(str_repeat('─', $length), $color);
    }

    public static function boxTop(string $title, int $boxWidth, CliColor $color): string
    {
        $cleanTitle = self::stripAnsi($title);
        $titleLength = self::displayWidth($cleanTitle);
        $dashCount = $boxWidth - $titleLength - 5;
        if ($dashCount < 0) {
            $dashCount = 0;
        }

        $border = $color->ansi();
        $reset = CliColor::reset();

        return "\n{$border}╭─ {$cleanTitle} " . str_repeat('─', $dashCount) . "╮{$reset}\n";
    }

    public static function boxRow(string $content, int $boxWidth, CliColor $color): string
    {
        $cleanLength = self::displayWidth($content);
        $padding = $boxWidth - $cleanLength - 3;
        if ($padding < 0) {
            $padding = 0;
        }

        $border = $color->ansi();
        $reset = CliColor::reset();

        return "{$border}│{$reset} {$content}" . str_repeat(' ', $padding) . "{$border}│{$reset}\n";
    }

    public static function boxBottom(int $boxWidth, CliColor $color): string
    {
        $dashCount = max(0, $boxWidth - 2);
        $border = $color->ansi();
        $reset = CliColor::reset();

        return "{$border}╰" . str_repeat('─', $dashCount) . "╯{$reset}\n";
    }

    private static function colorize(string $text, CliColor $color): string
    {
        return $color->ansi() . $text . CliColor::reset();
    }
}
