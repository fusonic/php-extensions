# UPGRADE

## Upgrade from `1.7.3` to `1.8.0`

- The message of `ConstraintViolationException` now puts the property path in front of each violation message, in the
  same format as the `detail` of the normalized response (`<property path>: <message>`, without a prefix when the path is
  empty). Violations are still joined with `; `. Update code or tests that compare the exact message:

  ```text
  Before: ConstraintViolation: This value should be of type int.
  After:  ConstraintViolation: quantity: This value should be of type int.
  ```

  The message uses the PHP property names. The normalized response can show other names, because Symfony applies the
  serializer's name converter there (e.g. `unit_price` for a property with `#[SerializedName('unit_price')]`).

  The bundle does not add the invalid values to the message. Violation messages with value placeholders (e.g. a custom
  `'The email {{ value }} is not valid.'`) still contain them, and property paths can contain keys sent by the client
  (e.g. `recipients[jane.doe@example.com]` for an array validated with `All`).
- The property path of `ArgumentCountConstraintViolation` is now the first missing constructor argument instead of the
  last required one.
