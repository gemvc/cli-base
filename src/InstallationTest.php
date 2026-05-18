<?php

declare(strict_types=1);

namespace Gemvc\CLI;

use Gemvc\CLI\Commands\AbstractBaseCrudGenerator;
use Gemvc\CLI\Commands\AbstractBaseGenerator;
use Gemvc\CLI\Commands\CliBoxShow;

/**
 * Verify gemvc/cli-base is wired correctly (autoload + core classes).
 * Framework-level checks (AbstractInit, init commands, startup paths) belong in gemvc/library tests.
 */
final class InstallationTest
{
    /**
     * @throws \RuntimeException
     */
    public static function verify(): bool
    {
        if (!class_exists(Command::class)) {
            throw new \RuntimeException('CLI autoloader not working: Gemvc\\CLI\\Command missing');
        }

        foreach (
            [
                FileSystemManager::class,
                CliBoxShow::class,
                AbstractBaseGenerator::class,
                AbstractBaseCrudGenerator::class,
            ] as $class
        ) {
            if (!class_exists($class)) {
                throw new \RuntimeException("CLI base class missing: {$class}");
            }
        }

        $commandReflection = new \ReflectionClass(Command::class);
        if (!$commandReflection->hasMethod('execute')) {
            throw new \RuntimeException('Command must declare execute()');
        }

        $fsReflection = new \ReflectionClass(FileSystemManager::class);
        foreach (['createDirectoryIfNotExists', 'copyFileWithConfirmation', 'confirmFileOverwrite'] as $method) {
            if (!$fsReflection->hasMethod($method)) {
                throw new \RuntimeException("FileSystemManager::{$method}() missing");
            }
        }

        return true;
    }
}
