<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests;

use Gemvc\CLI\Commands\AbstractBaseCrudGenerator;

/**
 * Short class name must be CreateService so getRequiredDirectories() matches GEMVC generator rules.
 *
 * @internal
 */
final class CreateService extends AbstractBaseCrudGenerator
{
    public function execute(): bool
    {
        return true;
    }

    /** @return array<string> */
    public function exposedDirectories(): array
    {
        $this->basePath = '/tmp/gemvc-cli-base-crud-test';
        return $this->getRequiredDirectories();
    }
}
