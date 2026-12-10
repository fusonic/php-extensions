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
  message are the original property names. The message still does not contain the invalid values.
- `ConstraintViolationException::__construct()` and `ConstraintViolationException::fromConstraintViolation()` accept an
  optional `?\Throwable $previous` argument.
- `ConstraintViolationErrorHandler::handleDenormalizeError()` passes the caught serializer or type error as `previous`,
  so `getPrevious()` of the thrown `ConstraintViolationException` now returns it.
