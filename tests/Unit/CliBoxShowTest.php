<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\Commands\CliBoxShow;
use PHPUnit\Framework\TestCase;

final class CliBoxShowTest extends TestCase
{
    public function testDisplayBox(): void
    {
        $box = new CliBoxShow();
        ob_start();
        $box->displayBox('Title', ['Line one']);
        $out = ob_get_clean();
        $this->assertStringContainsString('Title', $out);
        $this->assertStringContainsString('Line one', $out);
    }

    public function testDisplayAliasMethods(): void
    {
        $box = new CliBoxShow();
        $calls = [
            fn () => $box->displaySuccessBox('OK', ['done']),
            fn () => $box->displayInfoBox('Info', ['note']),
            fn () => $box->displayWarningBox('Warn', ['careful']),
            fn () => $box->displayErrorBox('Err', ['fail']),
            fn () => $box->displayMessageBox(['line']),
            fn () => $box->displayToolInstallationPrompt('T', 'Q?', 'Desc', 'Extra'),
        ];
        foreach ($calls as $call) {
            ob_start();
            $call();
            $this->assertNotSame('', ob_get_clean());
        }
    }
}
