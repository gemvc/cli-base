<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests\Stubs;

use Gemvc\CLI\Commands\AbstractBaseCrudGenerator;

/**
 * Short class name is arbitrary; use Create* stubs for getRequiredDirectories().
 *
 * @internal
 */
final class StubCrudGenerator extends AbstractBaseCrudGenerator
{
    public function execute(): bool
    {
        return true;
    }

    public function setBasePath(string $path): void
    {
        $this->basePath = $path;
    }

    public function setServiceName(string $name): void
    {
        $this->serviceName = $name;
    }

    /**
     * @param array<int, mixed> $args
     */
    public function setArgs(array $args): void
    {
        $this->args = $args;
    }

    public function callParseFlags(): void
    {
        $this->parseFlags();
    }

    public function callCreateService(): void
    {
        $this->createService();
    }

    public function callCreateController(): void
    {
        $this->createController();
    }

    public function callCreateModel(): void
    {
        $this->createModel();
    }

    public function callCreateTable(): bool
    {
        return $this->createTable();
    }
}
