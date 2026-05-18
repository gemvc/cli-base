<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\CliColor;
use Gemvc\CLI\Command;
use Gemvc\CliBase\Tests\Stubs\InspectableCommand;
use PHPUnit\Framework\TestCase;

final class CommandTest extends TestCase
{
    public function testConstructorStoresArgsAndExecute(): void
    {
        $cmd = new InspectableCommand(['create'], ['force' => true]);
        $this->assertTrue($cmd->execute());
    }

    public function testAnonymousConcreteCommand(): void
    {
        $cmd = new class extends Command {
            public function execute(): bool
            {
                return true;
            }
        };
        $this->assertTrue($cmd->execute());
    }

    public function testOutputHelpers(): void
    {
        $cmd = new InspectableCommand();
        ob_start();
        $cmd->callWrite('msg', CliColor::Green);
        $cmd->callInfo('info');
        $cmd->callWarning('warn');
        $cmd->callSuccess('ok');
        $out = ob_get_clean();

        $this->assertStringContainsString('msg', $out);
        $this->assertStringContainsString('info', $out);
        $this->assertStringContainsString('warn', $out);
        $this->assertStringContainsString('ok', $out);
    }

    public function testSupportsAnsiColorsOnUnix(): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('Unix-only ANSI default.');
        }
        $this->assertTrue((new InspectableCommand())->callSupportsAnsiColors());
    }
}
