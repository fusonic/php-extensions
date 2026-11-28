# UPGRADE

## Upgrade from `1.1` to `1.2`

### Optional dependencies are no longer installed automatically

The bundle no longer requires packages that are only needed for some of its features. They moved to `suggest` and are
no longer installed together with the bundle:

| Package                             | Needed for                                                                  |
|-------------------------------------|-----------------------------------------------------------------------------|
| `doctrine/dbal`                     | `AbstractUidType`, `UuidEntityIdType`                                       |
| `symfony/doctrine-bridge`           | `AbstractUidType`                                                           |
| `doctrine/orm` and `doctrine/doctrine-bundle` | Dispatching domain events of `fusonic/ddd-extensions` via the event bus |
| `doctrine/doctrine-fixtures-bundle` | `DevelopmentFixture`, `ProductionFixture`, `TestFixture`                    |
| `fakerphp/faker`                    | `DevelopmentFixture`                                                        |
| `symfony/security-core`             | `BaseVoter`                                                                 |

If your application uses any of these features but relied on the bundle to install the packages, require them yourself
before updating, for example:

```bash
composer require doctrine/dbal symfony/doctrine-bridge doctrine/orm doctrine/doctrine-bundle symfony/security-core
composer require --dev doctrine/doctrine-fixtures-bundle fakerphp/faker
```

Only require `doctrine/doctrine-fixtures-bundle` with `--dev` if you load fixtures in development and test environments
alone. If you load `ProductionFixture`s on deployment, require it (and `fakerphp/faker`, if used) without `--dev`.

The previously supported minimum versions still apply and are enforced via `conflict`, as are the excluded versions
in between (e.g. Symfony 7.0 to 7.2). The domain event dispatching now also needs at least `doctrine/orm` 3.2 and
`doctrine/doctrine-bundle` 2.13.

### Integrations are only registered when their bundle is enabled

- The `DomainEventLifecycleListener` of `fusonic/ddd-extensions` is only registered if DoctrineBundle is enabled and
  `doctrine/orm` is installed. Before, it was always registered.
- The (deprecated) `UuidEntityIdModelDescriber` is only registered if NelmioApiDocBundle is enabled. Before, it was
  always registered.

No changes are needed if these bundles are enabled in your application.

### New dependencies

- `symfony/config`, `symfony/http-foundation` and `symfony/property-access` are now required explicitly. They were
  already installed as dependencies of other packages, so nothing changes for your application.

## Upgrade from `1.0` to `1.1`

### Deprecated `UuidEntityId` in favour of `symfony/uid`

`UuidEntityId` and everything built around it is deprecated and will be removed in the next major version:

| Deprecated                                                    | Replacement                                                       |
|---------------------------------------------------------------|-------------------------------------------------------------------|
| `Fusonic\FrameworkBundle\Domain\Id\UuidEntityId`              | Extend `Symfony\Component\Uid\AbstractUid` or one of its subclasses (e.g. `UuidV7`) |
| `Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\UuidEntityIdType` | Extend `Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\AbstractUidType` |
| `Fusonic\FrameworkBundle\Infrastructure\Normalizer\UuidEntityIdNormalizer` | Not needed, Symfony's `UidNormalizer` handles `AbstractUid` |
| `Fusonic\FrameworkBundle\Infrastructure\Resolver\UuidEntityIdValueResolver` | Not needed, Symfony's `UidValueResolver` handles `AbstractUid` |
| `Fusonic\FrameworkBundle\Port\Http\UuidEntityIdModelDescriber` | Not needed, NelmioApiDocBundle describes `AbstractUid` natively |

Loading `UuidEntityId` or `UuidEntityIdType` (e.g. by extending them) triggers a runtime deprecation. The normalizer,
value resolver and model describer are only marked with `@deprecated`, but they do not trigger a runtime deprecation:
they are still registered automatically until they are removed, so existing `UuidEntityId` subclasses keep working.

#### ID classes

```diff
-use Fusonic\FrameworkBundle\Domain\Id\UuidEntityId;
+use Symfony\Component\Uid\UuidV7;

-final readonly class UserId extends UuidEntityId
+final class UserId extends UuidV7
 {
 }

 $id = new UserId();                  // generates a UUIDv7
 $id = UserId::fromString($string);
-$id->getValue();                     // Symfony\Component\Uid\Uuid
+$id;                                 // the ID itself is the Uuid
```

Things to watch out for:

- `AbstractUid` subclasses are not `readonly` and do not extend `Fusonic\DDDExtensions\Domain\Model\EntityId`. Adapt
  type hints such as `EntityId` or `ValueObject` accordingly.
- Replace `$id->getValue()` with `$id`. `equals()` and `__toString()` keep working as before.
- `isDefined()` does not exist on `AbstractUid`.
- **PHP-serialized IDs are not compatible.** `UuidEntityId` stores a `private Uuid $id`, `AbstractUid` a
  `protected string $uid`. IDs serialized with `serialize()` before the switch unserialize to an ID with an
  uninitialized `$uid`, so the first `__toString()` or `equals()` fails with "must not be accessed before
  initialization". After a rollback, unserializing new payloads fails right away. This affects e.g. Messenger messages
  in async transports using the default `PhpSerializer`, cache entries and session data. Before deploying, let async
  queues run empty (including failure transports you want to retry), clear caches and, if IDs are stored in the
  session, invalidate sessions. Values stored via Doctrine or serialized as JSON with the Symfony Serializer are not
  affected.

#### Doctrine types

```diff
-use Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\UuidEntityIdType;
+use Doctrine\Bundle\DoctrineBundle\Attribute\AsDbalType;
+use Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\AbstractUidType;

-final class UserIdType extends UuidEntityIdType
+#[AsDbalType]
+final class UserIdType extends AbstractUidType
 {
-    protected function getUuidEntityIdClass(): string
+    protected function getUidClass(): string
     {
         return UserId::class;
     }
-
-    protected function getDoctrineTypeName(): string
-    {
-        return 'user_id';
-    }
 }
```

With `#[AsDbalType]` (requires `doctrine/doctrine-bundle` 3.3 or newer) the type is registered automatically under
its class name, so the manual entry in `doctrine.dbal.types` can be removed. Map columns with
`#[ORM\Column(type: UserIdType::class)]`, or keep the previous name with `#[AsDbalType(name: 'user_id')]` so that
existing mappings keep working.

On older DoctrineBundle versions the attribute is silently ignored, so keep registering the type manually instead and
leave out `#[AsDbalType]`:

```yaml
doctrine:
    dbal:
        types:
            user_id: App\Doctrine\Types\UserIdType
```

On `doctrine/dbal` 3.x, `Type::getName()` is abstract, so the type additionally has to implement it:

```php
public function getName(): string
{
    return 'user_id';
}
```

`AbstractUidType` uses the same column type as `UuidEntityIdType` (native `UUID` on PostgreSQL, `CHAR(36)` elsewhere)
and stores the RFC 4122 string representation, so the stored data does not change. Unlike
`Symfony\Bridge\Doctrine\Types\AbstractUidType` (which falls back to `BINARY(16)`) it never stores UIDs in binary form.

Empty strings are now converted to `null`: `UuidEntityIdType` rejected `''` with a `ConversionException`, whereas
`AbstractUidType` inherits the behaviour of `Symfony\Bridge\Doctrine\Types\AbstractUidType`, which maps `''` to `null`.

On `doctrine/dbal` 4.x **no database migration is needed**. On `doctrine/dbal` 3.x, `AbstractUidType` requires a type
comment (`requiresSQLCommentHint()` returns `true`), whereas `UuidEntityIdType` did not. Unless type comments are
disabled (`disable_type_comments`), `doctrine:migrations:diff` therefore generates a migration that adds a `(DC2Type:…)`
comment to every affected ID column, and `doctrine:schema:validate` reports the schema as out of sync until it has run.
The migration only changes column comments, not the column type or the stored data.

### New dependencies

- `symfony/deprecation-contracts` and `symfony/doctrine-bridge` are now required.

## Upgrade from `0.2` to `0.3`

The `DevelopmentFixture` class changed and supports now a `seed` as well as a `locale` which can be set in the
constructor. Faker itself will now be instantiated when calling `getFaker`.
