# Upgrade 2.5 to 2.6

## `symfony/twig-bridge` is no longer installed

The bundle no longer requires `symfony/twig-bridge`. Only `TemplatedAttachmentEmail` needs it, so it moved to
`suggest`. If your application uses `TemplatedAttachmentEmail` but relied on the bundle to install the package, require
it yourself before updating:

```bash
composer require symfony/twig-bridge
```

The supported versions stay the same (Symfony 6.4, 7.3+ or 8) and are enforced via `conflict`.
