<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Stubs;

use Gemvc\CLI\CliColor;
use Gemvc\CLI\Command;

/**
 * Exposes protected Command helpers for unit tests (no exit in success when $shouldExit is false).
 *
 * @internal
 */
final class InspectableCommand extends Command
{
    public function execute(): bool
    {
        return true;
    }

    public function callWrite(string $message, CliColor $color = CliColor::White): void
    {
        $this->write($message, $color);
    }

    public function callInfo(string $message): void
    {
        $this->info($message);
    }

    public function callWarning(string $message): void
    {
        $this->warning($message);
    }

    public function callSuccess(string $message): void
    {
        $this->success($message, false);
    }

    public function callSupportsAnsiColors(): bool
    {
        return $this->supportsAnsiColors();
    }
}
