<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\InstallationTest;
use PHPUnit\Framework\TestCase;

final class InstallationTestTest extends TestCase
{
    public function testVerifySucceeds(): void
    {
        $this->assertTrue(InstallationTest::verify());
    }
}
