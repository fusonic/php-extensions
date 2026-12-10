# UPGRADE

## Upgrade from `1.7.3` to `1.8.0`

- The message of `ConstraintViolationException` now puts the property path in front of each violation message, in the
  same format as the `detail` of the normalized response (`<property path>: <message>`, without a prefix when the path is
  empty). Violations are still joined with `; `. Update code or tests that compare the exact message:

  ```text
  Before: ConstraintViolation: This value should be of type int.
  After:  ConstraintViolation: quantity: This value should be of type int.
  ```

  The message has no name converter, so if your application configures one for the normalizer, the paths in the
  message are the original property names. The message still does not contain the invalid values, but property paths
  can contain keys sent by the client (e.g. `recipients[jane.doe@example.com]` for an array validated with `All`).
- The message of `InvalidEnumException` no longer contains the invalid value (`Invalid enum value for <enum class>.`),
  as it may hold personal data. The bundle's enum normalizer replaces Symfony's for the whole serializer, so outside of
  the request DTO resolver this exception can reach logs and error trackers. Read the value from `$data` instead.
- The property path of `ArgumentCountConstraintViolation` is now the first missing constructor argument instead of the
  last required one.
