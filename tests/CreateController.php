<?php

declare(strict_types=1);

namespace Gemvc\CliBase\Tests;

use Gemvc\CLI\Commands\AbstractBaseCrudGenerator;

/** @internal */
final class CreateController extends AbstractBaseCrudGenerator
{
    public function execute(): bool
    {
        return true;
    }

    /** @return array<string> */
    public function requiredDirectories(string $basePath): array
    {
        $this->basePath = $basePath;
        return $this->getRequiredDirectories();
    }
}
