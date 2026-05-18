<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CliBase\Tests\CreateService;
use PHPUnit\Framework\TestCase;

final class AbstractBaseCrudGeneratorTest extends TestCase
{
    public function testGetRequiredDirectoriesForCreateServiceShortName(): void
    {
        $g = new CreateService();
        $dirs = $g->exposedDirectories();
        $this->assertContains('/tmp/gemvc-cli-base-crud-test/app/api', $dirs);
    }
}
