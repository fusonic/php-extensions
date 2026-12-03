# framework-bundle

[![License](https://img.shields.io/packagist/l/fusonic/framework-bundle?color=blue)](https://github.com/fusonic/php-framework-bundle/blob/main/LICENSE)
[![Latest Version](https://img.shields.io/github/tag/fusonic/php-framework-bundle.svg?color=blue)](https://github.com/fusonic/php-framework-bundle/releases)
[![Total Downloads](https://img.shields.io/packagist/dt/fusonic/framework-bundle.svg?color=blue)](https://packagist.org/packages/fusonic/framework-bundle)
[![php 8.4+](https://img.shields.io/badge/php-%3E%3D%208.4-blue.svg)](https://github.com/fusonic/php-framework-bundle/blob/main/composer.json)

* [About](#about)
* [Install](#install)
* [Usage](#usage)
* [Contributing](#contributing)

## About

This Symfony bundle provides an opinionated collection of classes and functionalities used throughout Fusonic's Symfony
projects, designed to simplify and standardize common development patterns.

Key features include:
- **Doctrine Entity Identifier Management**: Integration of [`symfony/uid`](https://github.com/symfony/uid) alongside
  [`fusonic/ddd-extensions`](https://github.com/fusonic/php-ddd-extensions) to allow Doctrine entities to use UUIDs in
  the form of typed classes as primary identifiers.
- **Message Bus Configurations**: Simplified handling of [`symfony/messenger`](https://github.com/symfony/messenger)
  message buses using typed classes, allowing for easier message dispatching and clean separation of commands, queries,
  and events.

## Install

Use [Composer](https://getcomposer.org/) to install the bundle.

```bash
composer require fusonic/framework-bundle
```

Requirements:
- PHP 8.4+
- Symfony 6.4, 7.3+ or 8

### Optional features

Some features depend on packages that are not installed together with the bundle. Install the ones you need:

| Feature                                                                    | Packages                                         |
|----------------------------------------------------------------------------|--------------------------------------------------|
| `AbstractUidType` Doctrine type                                            | `doctrine/dbal`, `symfony/doctrine-bridge`       |
| `UuidEntityIdType` Doctrine type (deprecated)                              | `doctrine/dbal`                                  |
| Dispatching domain events of `fusonic/ddd-extensions` via the event bus    | `doctrine/orm`, `doctrine/doctrine-bundle`       |
| `DevelopmentFixture`, `ProductionFixture`, `TestFixture`                   | `doctrine/doctrine-fixtures-bundle` (`fakerphp/faker` for `DevelopmentFixture`) |
| `BaseVoter`                                                                | `symfony/security-core`                          |
| API documentation for `UuidEntityId` (deprecated)                          | `nelmio/api-doc-bundle`                          |

Install `doctrine/doctrine-fixtures-bundle` and `fakerphp/faker` as dev dependencies (`--dev`) only if you load
fixtures in development and test environments alone. If you load `ProductionFixture`s on deployment, they must be
regular dependencies.

Services for these features are registered automatically: the domain event dispatching once DoctrineBundle is enabled
and `doctrine/orm` is installed, the API documentation once NelmioApiDocBundle is enabled.

The bundle does not install `symfony/security-bundle`. If your application uses Symfony Security (firewalls, access
control), require it yourself.

In case Symfony did not add the bundle to the bundle configuration, add the following (by default, located in
`config/bundles.php`):

```php
<?php

return [
    // ...
    Fusonic\FrameworkBundle\FusonicFrameworkBundle::class => ['all' => true],
];
```

## Configuration

The bundle assumes that the [`symfony/messenger`](https://github.com/symfony/messenger) bus services IDs for the
command, event, and query buses are as follows:
- `command.bus`
- `event.bus`
- `query.bus`

If this is not the case, you can freely configure the service IDs by creating a new
`config/packages/fusonic_framework.php` file (or an equivalent YAML file) as follows:

```php
<?php

use Symfony\Config\FusonicFrameworkConfig;

return static function (FusonicFrameworkConfig $frameworkConfig): void {
    $frameworkConfig
        ->messenger()
            ->bus()
                ->commandBus('command.bus.with.other.name');
                ->eventBus('event.bus.with.other.name')
                ->queryBus('query.bus.with.other.name');
};
```

## Contributing

This is a subtree split of the [fusonic/php-extensions](https://github.com/fusonic/php-extensions) repository. Please
create your pull requests there.
