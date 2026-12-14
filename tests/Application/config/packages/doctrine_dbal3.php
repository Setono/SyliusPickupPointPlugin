<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// DBAL 3 nests transactions with savepoints only when asked to (DBAL 4 always does, and DoctrineBundle 3, which
// requires DBAL 4, no longer has the option)
return static function (ContainerConfigurator $container): void {
    if (version_compare((string) InstalledVersions::getVersion('doctrine/dbal'), '4.0.0', '<')) {
        $container->extension('doctrine', ['dbal' => ['use_savepoints' => true]]);
    }
};
