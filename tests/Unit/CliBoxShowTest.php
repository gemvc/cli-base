<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\Commands\CliBoxShow;
use PHPUnit\Framework\TestCase;

final class CliBoxShowTest extends TestCase
{
    public function testDisplayBoxProducesOutput(): void
    {
        $box = new CliBoxShow();
        ob_start();
        $box->displayBox('Title', ['Line one', 'Line two']);
        $out = ob_get_clean();

        $this->assertStringContainsString('Title', $out);
        $this->assertStringContainsString('Line one', $out);
    }
}
