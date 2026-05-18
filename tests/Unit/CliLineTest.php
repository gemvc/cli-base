<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Unit;

use Gemvc\CLI\CliColor;
use Gemvc\CLI\CliLine;
use PHPUnit\Framework\TestCase;

final class CliLineTest extends TestCase
{
    public function testStripAnsiAndDisplayWidth(): void
    {
        $raw = "\033[32mHello\033[0m";
        $this->assertSame('Hello', CliLine::stripAnsi($raw));
        $this->assertSame(5, CliLine::displayWidth($raw));
    }

    public function testComputeBoxWidthUsesContentAndTitle(): void
    {
        $width = CliLine::computeBoxWidth('Hi', ['short', str_repeat('x', 40)]);
        $this->assertGreaterThanOrEqual(50, $width);
        $this->assertGreaterThanOrEqual(44, $width);
    }

    public function testHorizontalRepeatsRuleCharacter(): void
    {
        $line = CliLine::horizontal(5, CliColor::Green);
        $this->assertStringContainsString('─────', CliLine::stripAnsi($line));
        $this->assertStringContainsString(CliColor::Green->ansi(), $line);
    }

    public function testBoxTopRowAndBottom(): void
    {
        $color = CliColor::BrightYellow;
        $width = CliLine::computeBoxWidth('Title', ['Body']);
        $top = CliLine::boxTop('Title', $width, $color);
        $row = CliLine::boxRow('Body', $width, $color);
        $bottom = CliLine::boxBottom($width, $color);

        $this->assertStringContainsString('Title', $top);
        $this->assertStringContainsString('╭', CliLine::stripAnsi($top));
        $this->assertStringContainsString('Body', $row);
        $this->assertStringContainsString('│', CliLine::stripAnsi($row));
        $this->assertStringContainsString('╰', CliLine::stripAnsi($bottom));
    }
}
