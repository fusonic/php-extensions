# UPGRADE

## Upgrade from `1.0` to `1.1`

### Deprecated `UuidEntityId` in favour of `symfony/uid`

`UuidEntityId` and everything built around it is deprecated and will be removed in the next major version. Using any of
these classes now triggers a deprecation:

| Deprecated                                                    | Replacement                                                       |
|---------------------------------------------------------------|-------------------------------------------------------------------|
| `Fusonic\FrameworkBundle\Domain\Id\UuidEntityId`              | Extend `Symfony\Component\Uid\AbstractUid` or one of its subclasses (e.g. `UuidV7`) |
| `Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\UuidEntityIdType` | Extend `Fusonic\FrameworkBundle\Infrastructure\Doctrine\Types\AbstractUidType` |
| `Fusonic\FrameworkBundle\Infrastructure\Normalizer\UuidEntityIdNormalizer` | Not needed, Symfony's `UidNormalizer` handles `AbstractUid` |
| `Fusonic\FrameworkBundle\Infrastructure\Resolver\UuidEntityIdValueResolver` | Not needed, Symfony's `UidValueResolver` handles `AbstractUid` |
| `Fusonic\FrameworkBundle\Port\Http\UuidEntityIdModelDescriber` | Not needed, NelmioApiDocBundle describes `AbstractUid` natively |

The normalizer, value resolver and model describer are still registered automatically until they are removed, so
existing `UuidEntityId` subclasses keep working.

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

With `#[AsDbalType]` the type is registered automatically under its class name, so the manual entry in
`doctrine.dbal.types` can be removed. Map columns with `#[ORM\Column(type: UserIdType::class)]`, or keep the
previous name with `#[AsDbalType(name: 'user_id')]` so that existing mappings keep working.

`AbstractUidType` uses the same column type as `UuidEntityIdType` (native `UUID` on PostgreSQL, `CHAR(36)` elsewhere)
and stores the RFC 4122 string representation, so **no database migration is needed**. Unlike Symfony's own
`AbstractUidType` (which falls back to `BINARY(16)`) it never stores UIDs in binary form.

### New dependencies

- `symfony/deprecation-contracts` and `symfony/doctrine-bridge` are now required.

## Upgrade from `0.2` to `0.3`

The `DevelopmentFixture` class changed and supports now a `seed` as well as a `locale` which can be set in the
constructor. Faker itself will now be instantiated when calling `getFaker`.
