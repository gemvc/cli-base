<?php

declare(strict_types=1);

namespace Gemvc\CLI\Commands;

use Gemvc\CLI\CliColor;
use Gemvc\CLI\CliLine;
use Gemvc\CLI\Command;

/**
 * CLI Box Display Utility
 *
 * Composes {@see CliLine} primitives into aligned Unicode boxes for CLI output.
 */
class CliBoxShow extends Command
{
    /**
     * @param array<string> $lines
     */
    public function displayBox(string $title, array $lines, CliColor $color = CliColor::BrightYellow): void
    {
        $boxWidth = CliLine::computeBoxWidth($title, $lines);

        echo CliLine::boxTop($title, $boxWidth, $color);
        foreach ($lines as $line) {
            echo CliLine::boxRow($line, $boxWidth, $color);
        }
        echo CliLine::boxBottom($boxWidth, $color);
    }

    /**
     * @param array<string> $lines
     */
    public function displaySuccessBox(string $title, array $lines): void
    {
        $this->displayBox($title, $lines, CliColor::Green);
    }

    /**
     * @param array<string> $lines
     */
    public function displayInfoBox(string $title, array $lines): void
    {
        $this->displayBox($title, $lines, CliColor::Blue);
    }

    /**
     * @param array<string> $lines
     */
    public function displayWarningBox(string $title, array $lines): void
    {
        $this->displayBox($title, $lines, CliColor::BrightYellow);
    }

    /**
     * @param array<string> $lines
     */
    public function displayErrorBox(string $title, array $lines): void
    {
        $this->displayBox($title, $lines, CliColor::Red);
    }

    /**
     * @param array<string> $lines
     */
    public function displayMessageBox(array $lines, CliColor $color = CliColor::BrightYellow): void
    {
        $this->displayBox('', $lines, $color);
    }

    public function displayToolInstallationPrompt(string $title, string $question, string $description, string $additionalInfo = ''): void
    {
        $lines = [
            $question,
            $description,
        ];

        if ($additionalInfo) {
            $lines[] = $additionalInfo;
        }

        $this->displayBox($title, $lines);
    }

    public function execute(): bool
    {
        $this->error('CliBoxShow is a utility class and should not be executed directly.');
        return false;
    }
}
