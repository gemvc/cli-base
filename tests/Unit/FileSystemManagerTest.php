<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\FileSystemManager;
use PHPUnit\Framework\TestCase;

final class FileSystemManagerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/gemvc_fs_' . bin2hex(random_bytes(4));
        mkdir($this->root, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->root);
    }

    public function testCreateDirectoryIfNotExists(): void
    {
        $path = $this->root . '/new-dir';
        $fs = new FileSystemManager(true, false);
        $fs->createDirectoryIfNotExists($path);
        $this->assertDirectoryExists($path);

        $fsVerbose = new FileSystemManager(true, true);
        ob_start();
        $fsVerbose->createDirectoryIfNotExists($path);
        $this->assertStringContainsString('already exists', (string) ob_get_clean());
    }

    public function testCreateDirectories(): void
    {
        $fs = new FileSystemManager(true, false);
        $fs->createDirectories([$this->root . '/a', $this->root . '/b']);
        $this->assertDirectoryExists($this->root . '/a');
        $this->assertDirectoryExists($this->root . '/b');
    }

    public function testCopyFileWithConfirmationNonInteractive(): void
    {
        $src = $this->root . '/src.txt';
        $dst = $this->root . '/dst.txt';
        file_put_contents($src, 'content');
        file_put_contents($dst, 'old');

        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyFileWithConfirmation($src, $dst, 'dst.txt');
        ob_end_clean();

        $this->assertSame('content', file_get_contents($dst));
    }

    public function testCopyComposerJsonBacksUpExisting(): void
    {
        $src = $this->root . '/composer-src.json';
        $dst = $this->root . '/composer.json';
        file_put_contents($src, '{"new":true}');
        file_put_contents($dst, '{"old":true}');

        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyFileWithConfirmation($src, $dst, 'composer.json');
        ob_end_clean();

        $this->assertFileExists($this->root . '/composer.json.old.backup');
        $this->assertSame('{"new":true}', file_get_contents($dst));
    }

    public function testCopyDirectoryContents(): void
    {
        $fixture = dirname(__DIR__) . '/Fixtures/pkg/src/CLI/templates';
        $target = $this->root . '/out';
        mkdir($target, 0755, true);

        $fs = new FileSystemManager(true, false);
        $fs->copyDirectoryContents($fixture, $target);
        $this->assertFileExists($target . '/sample.txt');
    }

    public function testWriteFileAndConfirmForNewPath(): void
    {
        $path = $this->root . '/written.txt';
        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->writeFile($path, 'data', 'Test');
        ob_end_clean();
        $this->assertSame('data', file_get_contents($path));
        $this->assertTrue($fs->confirmFileOverwrite($this->root . '/missing.txt'));
    }

    public function testEnsureDirectoryExistsAndExistsChecks(): void
    {
        $fs = new FileSystemManager(true, false);
        $dir = $this->root . '/ensure';
        $fs->ensureDirectoryExists($dir);
        $file = $dir . '/f.txt';
        file_put_contents($file, '1');

        $this->assertTrue($fs->directoryExists($dir));
        $this->assertTrue($fs->fileExists($file));
        $this->assertFalse($fs->fileExists($this->root . '/nope'));
        $this->assertFalse($fs->directoryExists($this->root . '/nope-dir'));
    }

    public function testCopyReadmeToRoot(): void
    {
        $fixtures = dirname(__DIR__) . '/Fixtures';
        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyReadmeToRoot($fixtures . '/pkg', $this->root);
        ob_end_clean();
        $this->assertFileExists($this->root . '/README.md');
    }

    public function testCopyReadmeSkipsWhenMissing(): void
    {
        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyReadmeToRoot($this->root . '/no-pkg', $this->root);
        $out = ob_get_clean();
        $this->assertStringContainsString('skipping README copy', $out);
    }

    public function testCopyTemplatesFolder(): void
    {
        $fixtures = dirname(__DIR__) . '/Fixtures';
        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyTemplatesFolder($fixtures . '/pkg', $this->root);
        ob_end_clean();
        $this->assertFileExists($this->root . '/templates/sample.txt');
    }

    public function testCopyTemplatesFolderWarnsWhenMissing(): void
    {
        $fs = new FileSystemManager(true, false);
        ob_start();
        $fs->copyTemplatesFolder($this->root . '/no-pkg', $this->root);
        $out = ob_get_clean();
        $this->assertStringContainsString('Templates directory not found', $out);
    }

    public function testGetFileContent(): void
    {
        $path = $this->root . '/read.txt';
        file_put_contents($path, 'payload');
        $fs = new FileSystemManager();
        $this->assertSame('payload', $fs->getFileContent($path));
    }

    public function testGetFileContentThrowsWhenMissing(): void
    {
        $this->expectException(\RuntimeException::class);
        (new FileSystemManager())->getFileContent($this->root . '/missing.txt');
    }

    public function testNonInteractiveGetterSetter(): void
    {
        $fs = new FileSystemManager();
        $this->assertFalse($fs->isNonInteractive());
        $fs->setNonInteractive(true);
        $this->assertTrue($fs->isNonInteractive());
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }
        foreach (scandir($path) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $full = $path . DIRECTORY_SEPARATOR . $item;
            is_dir($full) ? $this->removeTree($full) : unlink($full);
        }
        rmdir($path);
    }
}
