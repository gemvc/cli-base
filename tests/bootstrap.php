<?php

declare(strict_types=1);

$cliBaseRoot = dirname(__DIR__);
$monorepoAutoload = dirname($cliBaseRoot) . '/vendor/autoload.php';
$localAutoload = $cliBaseRoot . '/vendor/autoload.php';

if (is_file($monorepoAutoload)) {
    require_once $monorepoAutoload;
} elseif (is_file($localAutoload)) {
    require_once $localAutoload;
} else {
    fwrite(STDERR, "Autoload not found. Run `composer install` from the monorepo root or from cli-base/.\n");
    exit(1);
}

error_reporting(E_ALL);
