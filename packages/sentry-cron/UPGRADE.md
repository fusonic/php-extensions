# UPGRADE

## Upgrade from `1.2` to `1.3`

### `symfony/messenger` is no longer installed

The library no longer requires `symfony/messenger`. Only `SentryAsyncCheckInMessengerSubscriber`, used for
[async events](README.md#async-events), needs it, so it moved to `suggest`. If your application uses async events but
relied on the library to install the package, require it yourself before updating:

```bash
composer require symfony/messenger
```

The supported versions stay the same (Symfony 6.4, 7.3+ or 8) and are enforced via `conflict`.
