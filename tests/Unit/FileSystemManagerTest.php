<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\FileSystemManager;
use PHPUnit\Framework\TestCase;

final class FileSystemManagerTest extends TestCase
{
    public function testCreateDirectoryIfNotExistsCreatesDirectory(): void
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gemvc_cli_base_test_' . bin2hex(random_bytes(4));
        $this->assertDirectoryDoesNotExist($base);

        $fs = new FileSystemManager(true, false);
        $fs->createDirectoryIfNotExists($base);

        $this->assertDirectoryExists($base);
        rmdir($base);
    }

    public function testFileExistsDelegates(): void
    {
        $fs = new FileSystemManager(true, false);
        $this->assertFalse($fs->fileExists(sys_get_temp_dir() . '/nonexistent-gemvc-cli-base-' . uniqid('', true)));
    }
}
