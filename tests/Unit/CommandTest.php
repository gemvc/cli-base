<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\Command;
use PHPUnit\Framework\TestCase;

final class CommandTest extends TestCase
{
    public function testConcreteCommandCanExecute(): void
    {
        $cmd = new class extends Command {
            public function execute(): bool
            {
                return true;
            }
        };

        $this->assertTrue($cmd->execute());
    }
}
