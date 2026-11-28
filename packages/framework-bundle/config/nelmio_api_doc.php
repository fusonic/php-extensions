<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

use Fusonic\FrameworkBundle\Port\Http\UuidEntityIdModelDescriber;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/*
 * Only loaded if NelmioApiDocBundle is enabled.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    /*
     * Configuration related to UuidEntityId ↓
     */
    $services->set(UuidEntityIdModelDescriber::class)
        // Priority 150 is important so that the custom model describer is called before Nelmio's ObjectModelDescriber
        ->tag('nelmio_api_doc.model_describer', ['priority' => 150]);
};
