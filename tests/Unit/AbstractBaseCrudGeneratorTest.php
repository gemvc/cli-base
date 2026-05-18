<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CliBase\Tests\CreateController;
use Gemvc\CliBase\Tests\CreateCrud;
use Gemvc\CliBase\Tests\CreateModel;
use Gemvc\CliBase\Tests\CreateService;
use Gemvc\CliBase\Tests\CreateTable;
use Gemvc\CliBase\Tests\Stubs\StubCrudGenerator;
use PHPUnit\Framework\TestCase;

final class AbstractBaseCrudGeneratorTest extends TestCase
{
    private string $basePath;

    protected function setUp(): void
    {
        $this->basePath = sys_get_temp_dir() . '/gemvc_crud_' . bin2hex(random_bytes(4));
        mkdir($this->basePath, 0755, true);
        $cli = $this->basePath . '/templates/cli';
        mkdir($cli, 0755, true);
        $fixture = dirname(__DIR__) . '/Fixtures/templates/cli';
        foreach (['service', 'controller', 'model', 'table'] as $name) {
            copy($fixture . '/' . $name . '.template', $cli . '/' . $name . '.template');
        }
        foreach (['api', 'controller', 'model', 'table'] as $segment) {
            mkdir($this->basePath . '/app/' . $segment, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->basePath);
    }

    public function testRequiredDirectoriesPerGeneratorShortName(): void
    {
        $this->assertContains(
            $this->basePath . '/app/api',
            (new CreateService())->requiredDirectories($this->basePath)
        );
        $this->assertContains(
            $this->basePath . '/app/controller',
            (new CreateController())->requiredDirectories($this->basePath)
        );
        $this->assertContains(
            $this->basePath . '/app/model',
            (new CreateModel())->requiredDirectories($this->basePath)
        );
        $this->assertContains(
            $this->basePath . '/app/table',
            (new CreateTable())->requiredDirectories($this->basePath)
        );
        $crudDirs = (new CreateCrud())->requiredDirectories($this->basePath);
        $this->assertContains($this->basePath . '/app/api', $crudDirs);
        $this->assertContains($this->basePath . '/app/controller', $crudDirs);
    }

    public function testParseFlagsAndGetBasePath(): void
    {
        $g = new StubCrudGenerator();
        $g->setBasePath($this->basePath);
        $g->setArgs(['User', '-cmt']);
        $g->callParseFlags();
        $this->assertSame($this->basePath, $g->getBasePath());
    }

    public function testCreateMethodsWithFlags(): void
    {
        $g = new StubCrudGenerator();
        $g->setBasePath($this->basePath);
        $g->setServiceName('User');
        $g->setArgs(['User', '-cmt']);
        $g->callParseFlags();

        ob_start();
        $g->callCreateService();
        $g->callCreateController();
        $g->callCreateModel();
        $this->assertTrue($g->callCreateTable());
        ob_end_clean();

        $this->assertFileExists($this->basePath . '/app/api/User.php');
        $this->assertFileExists($this->basePath . '/app/controller/UserController.php');
        $this->assertFileExists($this->basePath . '/app/model/UserModel.php');
        $this->assertFileExists($this->basePath . '/app/table/UserTable.php');
    }

    public function testCreateMethodsSkipWhenFlagsOff(): void
    {
        $g = new StubCrudGenerator();
        $g->setBasePath($this->basePath);
        $g->setServiceName('User');
        $g->callParseFlags();

        $g->callCreateService();
        $g->callCreateController();
        $g->callCreateModel();
        $this->assertFalse($g->callCreateTable());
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
