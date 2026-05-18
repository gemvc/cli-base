<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CliBase\Tests\Stubs\StubGenerator;
use PHPUnit\Framework\TestCase;

final class AbstractBaseGeneratorTest extends TestCase
{
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->projectRoot = sys_get_temp_dir() . '/gemvc_gen_' . bin2hex(random_bytes(4));
        $cli = $this->projectRoot . '/templates/cli';
        mkdir($cli, 0755, true);
        $fixture = dirname(__DIR__) . '/Fixtures/templates/cli';
        foreach (['service', 'controller', 'model', 'table'] as $name) {
            copy($fixture . '/' . $name . '.template', $cli . '/' . $name . '.template');
        }
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->projectRoot);
    }

    public function testFormatServiceName(): void
    {
        $g = new StubGenerator();
        $this->assertSame('User', $g->callFormatServiceName('USER'));
    }

    public function testReplaceTemplateVariables(): void
    {
        $g = new StubGenerator();
        $this->assertSame(
            'Hello User',
            $g->callReplaceTemplateVariables('Hello {$serviceName}', ['serviceName' => 'User'])
        );
    }

    public function testGetTemplateFromProject(): void
    {
        $g = new StubGenerator();
        $g->setBasePath($this->projectRoot);
        $this->assertStringContainsString('{$serviceName}', $g->callGetTemplate('service'));
    }

    public function testGetTemplateThrowsWhenMissing(): void
    {
        $g = new StubGenerator();
        $g->setBasePath($this->projectRoot . '/empty');
        $this->expectException(\RuntimeException::class);
        $g->callGetTemplate('missing');
    }

    public function testDetermineProjectRoot(): void
    {
        $g = new StubGenerator();
        $this->assertNotSame('', $g->callDetermineProjectRoot());
    }

    public function testGetGemvcLibraryInstallPath(): void
    {
        $g = new StubGenerator();
        $path = $g->callGetGemvcLibraryInstallPath();
        $this->assertTrue($path === null || is_string($path));
    }

    public function testCreateDirectoriesConfirmAndWriteFile(): void
    {
        $dir = $this->projectRoot . '/app';
        $file = $dir . '/file.txt';
        $g = new StubGenerator();
        $g->callCreateDirectories([$dir]);
        $this->assertDirectoryExists($dir);
        $this->assertTrue($g->callConfirmOverwrite($file));
        $g->callWriteFile($file, 'x', 'Test');
        $this->assertSame('x', file_get_contents($file));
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
