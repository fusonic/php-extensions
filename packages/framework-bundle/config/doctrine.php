<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

use Fusonic\DDDExtensions\Doctrine\LifecycleListener\DomainEventLifecycleListener;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Only loaded if DoctrineBundle is enabled and doctrine/orm is installed.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    /*
     * Configuration related to fusonic/ddd-extensions ↓
     */
    $services->set(DomainEventLifecycleListener::class)
        ->tag('doctrine.event_listener', ['event' => 'postPersist', 'priority' => 500])
        ->tag('doctrine.event_listener', ['event' => 'postUpdate', 'priority' => 500])
        ->tag('doctrine.event_listener', ['event' => 'postRemove', 'priority' => 500])
        ->tag('doctrine.event_listener', ['event' => 'postFlush', 'priority' => 500]);
};
