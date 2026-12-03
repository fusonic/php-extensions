# UPGRADE

## Upgrade from `1.0` to `1.1`

### `symfony/dom-crawler` is no longer installed

The bundle no longer requires `symfony/dom-crawler`, which it never used. If your application uses it (for example
through `KernelBrowser` in functional tests) but relied on the bundle to install it, require it yourself before
updating:

```bash
composer require --dev symfony/dom-crawler
```

Leave out `--dev` if your application uses it outside of tests.

### New dependencies

- `psr/log`, `symfony/http-foundation` and `symfony/http-kernel` are now required explicitly. They were already
  installed as dependencies of `nelmio/api-doc-bundle`, so nothing changes for your application.
