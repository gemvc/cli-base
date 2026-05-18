<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Stubs;

use Gemvc\CLI\Commands\AbstractBaseGenerator;

/**
 * @internal
 */
final class StubGenerator extends AbstractBaseGenerator
{
    public function execute(): bool
    {
        return true;
    }

    public function setBasePath(string $path): void
    {
        $this->basePath = $path;
    }

    public function callFormatServiceName(string $name): string
    {
        return $this->formatServiceName($name);
    }

    /**
     * @param array<string> $directories
     */
    public function callCreateDirectories(array $directories): void
    {
        $this->createDirectories($directories);
    }

    public function callConfirmOverwrite(string $path): bool
    {
        return $this->confirmOverwrite($path);
    }

    public function callWriteFile(string $path, string $content, string $fileType): void
    {
        $this->writeFile($path, $content, $fileType);
    }

    public function callDetermineProjectRoot(): string
    {
        return $this->determineProjectRoot();
    }

    public function callGetGemvcLibraryInstallPath(): ?string
    {
        return $this->getGemvcLibraryInstallPath();
    }

    public function callGetTemplate(string $name): string
    {
        return $this->getTemplate($name);
    }

    /**
     * @param array<string, string> $variables
     */
    public function callReplaceTemplateVariables(string $content, array $variables): string
    {
        return $this->replaceTemplateVariables($content, $variables);
    }
}
