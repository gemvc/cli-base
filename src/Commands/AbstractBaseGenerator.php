<?php

namespace Gemvc\CLI\Commands;

use Gemvc\CLI\Command;
use Gemvc\CLI\FileSystemManager;

abstract class AbstractBaseGenerator extends Command
{
    protected string $serviceName;
    protected string $basePath;
    /** @var array<string, bool> */
    protected array $flags = [];
    protected FileSystemManager $fileSystem;

    public function __construct(array $args = [], array $options = [])
    {
        parent::__construct($args, $options);
        $this->fileSystem = new FileSystemManager(false); // Default to interactive mode
    }

    /**
     * Format service name to proper case
     */
    protected function formatServiceName(string $name): string
    {
        return ucfirst(strtolower($name));
    }

    /**
     * @param array<string> $directories
     * @throws \RuntimeException
     */
    protected function createDirectories(array $directories): void
    {
        $this->fileSystem->createDirectories($directories);
    }

    /**
     * Confirm file overwrite
     */
    protected function confirmOverwrite(string $path): bool
    {
        return $this->fileSystem->confirmFileOverwrite($path);
    }

    /**
     * Write file to disk
     */
    protected function writeFile(string $path, string $content, string $fileType): void
    {
        $this->fileSystem->writeFile($path, $content, $fileType);
    }

    /**
     * Determine project root directory
     */
    protected function determineProjectRoot(): string
    {
        // Start with composer's vendor directory (where this file is located)
        $vendorDir = dirname(__DIR__, 4);

        // If we're in the vendor directory, the project root is one level up
        if (basename($vendorDir) === 'vendor') {
            return dirname($vendorDir);
        }

        // Fallback to current directory if we can't determine project root
        return getcwd() ?: '.';
    }

    /**
     * Install path of gemvc/library when installed via Composer (for vendor templates).
     */
    protected function getGemvcLibraryInstallPath(): ?string
    {
        if (!class_exists(\Composer\InstalledVersions::class, false)) {
            return null;
        }
        $path = \Composer\InstalledVersions::getInstallPath('gemvc/library');
        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * Get template content from project root
     */
    protected function getTemplate(string $templateName): string
    {
        // Try project root templates first (user customizable)
        $projectRoot = $this->basePath ?? $this->determineProjectRoot();
        $templatePath = $projectRoot . DIRECTORY_SEPARATOR . "templates" . DIRECTORY_SEPARATOR . "cli" . DIRECTORY_SEPARATOR . "{$templateName}.template";

        if (file_exists($templatePath)) {
            $content = file_get_contents($templatePath);
            if ($content === false) {
                throw new \RuntimeException("Failed to read template: {$templatePath}");
            }
            return $content;
        }

        // Fallback: templates shipped with gemvc/library
        $libraryRoot = $this->getGemvcLibraryInstallPath();
        if ($libraryRoot !== null) {
            $vendorTemplatePath = $libraryRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'CLI' . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'cli' . DIRECTORY_SEPARATOR . "{$templateName}.template";
            if (file_exists($vendorTemplatePath)) {
                $this->warning("Using vendor template for {$templateName} - consider copying templates to project root");
                $content = file_get_contents($vendorTemplatePath);
                if ($content === false) {
                    throw new \RuntimeException("Failed to read vendor template: {$vendorTemplatePath}");
                }
                return $content;
            }
        }

        // Monorepo dev: gemvc/cli-base next to gemvc/src (framework root = three levels up from this file)
        $monorepoRoot = dirname(__DIR__, 3);
        $legacyPath = $monorepoRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'CLI' . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'cli' . DIRECTORY_SEPARATOR . "{$templateName}.template";
        if (file_exists($legacyPath)) {
            $this->warning("Using legacy path template for {$templateName}");
            $content = file_get_contents($legacyPath);
            if ($content === false) {
                throw new \RuntimeException("Failed to read template: {$legacyPath}");
            }
            return $content;
        }

        throw new \RuntimeException("Template not found: {$templateName} (checked project templates and gemvc/library)");
    }

    /**
     * Replace template variables
     *
     * @param array<string, string> $variables
     */
    protected function replaceTemplateVariables(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{$' . $key . '}', $value, $content);
        }
        return $content;
    }

    abstract public function execute(): bool;
}
