<?php

declare(strict_types=1);

namespace Gemvc\CLI;

abstract class Command
{
    /** @var array<int, mixed> */
    protected array $args;
    /** @var array<string, mixed> */
    protected array $options;

    /**
     * @param array<int, mixed> $args
     * @param array<string, mixed> $options
     */
    public function __construct(array $args = [], array $options = [])
    {
        $this->args = $args;
        $this->options = $options;
    }

    abstract public function execute(): bool;

    protected function supportsAnsiColors(): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return (
                false !== getenv('ANSICON') ||
                'ON' === getenv(name: 'ConEmuANSI') ||
                'xterm' === getenv('TERM') ||
                'Hyper' === getenv('TERM_PROGRAM')
            );
        }

        return true;
    }

    protected function write(string $message, CliColor $color = CliColor::White): void
    {
        if ($this->supportsAnsiColors()) {
            echo $color->ansi() . $message . CliColor::reset();
        } else {
            echo $message;
        }
    }

    protected function error(string $message): void
    {
        if ($this->supportsAnsiColors()) {
            echo CliColor::Red->ansi() . $message . CliColor::reset() . "\n";
        } else {
            echo "Error: {$message}\n";
        }
        exit(1);
    }

    protected function success(string $message, bool $shouldExit = true): void
    {
        if ($this->supportsAnsiColors()) {
            echo CliColor::Green->ansi() . "✓ {$message}" . CliColor::reset() . "\n";
        } else {
            echo "Success: {$message}\n";
        }
        if ($shouldExit) {
            exit(0);
        }
    }

    protected function info(string $message): void
    {
        if ($this->supportsAnsiColors()) {
            echo CliColor::Blue->ansi() . $message . CliColor::reset() . "\n";
        } else {
            echo "Info: {$message}\n";
        }
    }

    protected function warning(string $message): void
    {
        if ($this->supportsAnsiColors()) {
            echo CliColor::Yellow->ansi() . $message . CliColor::reset() . "\n";
        } else {
            echo "Warning: {$message}\n";
        }
    }
}
