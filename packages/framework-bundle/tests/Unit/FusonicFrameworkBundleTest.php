<?php

/*
 * Copyright (c) Fusonic GmbH. All rights reserved.
 * Licensed under the MIT License. See LICENSE file in the project root for license information.
 */

declare(strict_types=1);

namespace Fusonic\FrameworkBundle\Tests\Unit;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Fusonic\DDDExtensions\Doctrine\LifecycleListener\DomainEventLifecycleListener;
use Fusonic\FrameworkBundle\Application\Messenger\Bus\CommandBus;
use Fusonic\FrameworkBundle\Application\Messenger\Bus\EventBus;
use Fusonic\FrameworkBundle\Application\Messenger\Bus\QueryBus;
use Fusonic\FrameworkBundle\FusonicFrameworkBundle;
use Fusonic\FrameworkBundle\Infrastructure\Normalizer\CollectionResponseNormalizer;
use Fusonic\FrameworkBundle\Port\Http\UuidEntityIdModelDescriber;
use Nelmio\ApiDocBundle\NelmioApiDocBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Messenger\MessageBus;

final class FusonicFrameworkBundleTest extends TestCase
{
    private const array CUSTOM_BUS_CONFIG = [
        'messenger' => [
            'bus' => [
                'command_bus' => 'custom.command.bus',
                'event_bus' => 'custom.event.bus',
                'query_bus' => 'custom.query.bus',
            ],
        ],
    ];

    public function testCoreServicesAreRegisteredWithoutOptionalBundles(): void
    {
        // act
        $container = $this->createContainer([]);

        // assert
        self::assertTrue($container->hasDefinition(CommandBus::class));
        self::assertTrue($container->hasDefinition(EventBus::class));
        self::assertTrue($container->hasDefinition(QueryBus::class));
        self::assertTrue($container->hasDefinition(CollectionResponseNormalizer::class));
        self::assertFalse($container->hasDefinition(DomainEventLifecycleListener::class));
        self::assertFalse($container->hasDefinition(UuidEntityIdModelDescriber::class));
    }

    public function testDoctrineIntegrationIsRegisteredWithDoctrineBundle(): void
    {
        // act
        $container = $this->createContainer(['DoctrineBundle' => DoctrineBundle::class]);

        // assert
        self::assertTrue($container->hasDefinition(DomainEventLifecycleListener::class));
        self::assertFalse($container->hasDefinition(UuidEntityIdModelDescriber::class));
    }

    public function testNelmioIntegrationIsRegisteredWithNelmioApiDocBundle(): void
    {
        // act
        $container = $this->createContainer(['NelmioApiDocBundle' => NelmioApiDocBundle::class]);

        // assert
        self::assertTrue($container->hasDefinition(UuidEntityIdModelDescriber::class));
        self::assertFalse($container->hasDefinition(DomainEventLifecycleListener::class));
    }

    public function testCompilesWithoutOptionalBundles(): void
    {
        // arrange
        $container = $this->createContainer([]);
        $this->registerBuses($container);

        // act
        $container->compile(true);

        // assert
        $this->assertBusArgument($container, CommandBus::class, 'command.bus');
        $this->assertBusArgument($container, EventBus::class, 'event.bus');
        $this->assertBusArgument($container, QueryBus::class, 'query.bus');
    }

    public function testBusesUseConfiguredBusServiceIds(): void
    {
        // arrange
        $container = $this->createContainer([], self::CUSTOM_BUS_CONFIG);
        $this->registerBuses($container);

        // act
        $container->compile(true);

        // assert
        $this->assertBusArgument($container, CommandBus::class, 'custom.command.bus');
        $this->assertBusArgument($container, EventBus::class, 'custom.event.bus');
        $this->assertBusArgument($container, QueryBus::class, 'custom.query.bus');
    }

    public function testDomainEventLifecycleListenerUsesConfiguredEventBus(): void
    {
        // arrange
        $container = $this->createContainer(['DoctrineBundle' => DoctrineBundle::class]);
        $this->registerBuses($container);
        $container->getDefinition(DomainEventLifecycleListener::class)->setPublic(true);

        // act
        $container->compile(true);

        // assert
        $this->assertBusArgument($container, DomainEventLifecycleListener::class, 'event.bus');
    }

    public function testAliasedDomainEventLifecycleListenerUsesConfiguredEventBus(): void
    {
        // arrange
        $container = $this->createContainer(['DoctrineBundle' => DoctrineBundle::class]);
        $this->registerBuses($container);
        $container->removeDefinition(DomainEventLifecycleListener::class);
        $container->register('app.domain_event_listener', DomainEventLifecycleListener::class)->setPublic(true);
        $container->setAlias(DomainEventLifecycleListener::class, 'app.domain_event_listener');

        // act
        $container->compile(true);

        // assert
        $this->assertBusArgument($container, 'app.domain_event_listener', 'event.bus');
    }

    /**
     * @param array<string, class-string> $bundles
     * @param array<string, mixed>        $config
     */
    private function createContainer(array $bundles, array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        $container->setParameter('kernel.bundles_metadata', []);
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $container->setParameter('kernel.project_dir', sys_get_temp_dir());

        $bundle = new FusonicFrameworkBundle();
        $bundle->build($container);

        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([$config], $container);

        return $container;
    }

    private function registerBuses(ContainerBuilder $container): void
    {
        foreach (['command.bus', 'event.bus', 'query.bus', 'custom.command.bus', 'custom.event.bus', 'custom.query.bus'] as $busServiceId) {
            $container->register($busServiceId, MessageBus::class)->setPublic(true);
        }

        foreach ([CommandBus::class, EventBus::class, QueryBus::class] as $class) {
            $container->getDefinition($class)->setPublic(true);
        }

        // Provided by the serializer of FrameworkBundle
        $container->register('serializer.normalizer.object', \stdClass::class);
    }

    private function assertBusArgument(ContainerBuilder $container, string $serviceId, string $expectedBusServiceId): void
    {
        $bus = $container->getDefinition($serviceId)->getArgument(0);
        self::assertInstanceOf(Reference::class, $bus);
        self::assertSame($expectedBusServiceId, (string) $bus);
    }
}
