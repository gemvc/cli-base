<?php

declare(strict_types=1);

namespace Gemvc\CLI;

/**
 * Unified ANSI color codes for CLI output.
 */
enum CliColor
{
    case White;
    case Green;
    case Red;
    case Yellow;
    case Blue;
    case Cyan;
    case BrightYellow;

    public function ansi(): string
    {
        return match ($this) {
            self::White => "\033[37m",
            self::Green => "\033[32m",
            self::Red => "\033[31m",
            self::Yellow => "\033[33m",
            self::Blue => "\033[34m",
            self::Cyan => "\033[34m",
            self::BrightYellow => "\033[1;33m",
        };
    }

    public static function reset(): string
    {
        return "\033[0m";
    }
}
