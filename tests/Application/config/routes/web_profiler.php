<?php

declare(strict_types=1);

use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

// The WebProfilerBundle ships its routes in PHP since Symfony 7.3 and dropped the XML ones in 8.0, while 6.4 only has
// the XML ones: import whichever this version has
return static function (RoutingConfigurator $routes): void {
    if ('dev' !== $routes->env()) {
        return;
    }

    $directory = dirname((string) (new ReflectionClass(WebProfilerBundle::class))->getFileName()) . '/Resources/config/routing';
    $format = is_file($directory . '/wdt.php') ? 'php' : 'xml';

    $routes->import('@WebProfilerBundle/Resources/config/routing/wdt.' . $format)->prefix('/_wdt');
    $routes->import('@WebProfilerBundle/Resources/config/routing/profiler.' . $format)->prefix('/_profiler');
};
