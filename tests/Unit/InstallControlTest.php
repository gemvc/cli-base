<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\InstallControl;
use PHPUnit\Framework\TestCase;

final class InstallControlTest extends TestCase
{
    public function testVerifySucceeds(): void
    {
        $this->assertTrue(InstallControl::verify());
    }
}
