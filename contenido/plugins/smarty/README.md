# Smarty plugin

The Smarty object is treated as a singleton. You can access it in any CONTENIDO
context with:

```php
$mySmarty = cSmartyFrontend::getInstance();
```

## Smarty templates

Smarty templates are named `FILENAME.html`.

## Resetting Smarty paths

Reset the Smarty paths to their default values with:

```php
cSmartyFrontend::resetPaths();
```

## Updating Smarty

To update to the latest version of Smarty:

1. Download the latest version from [smarty.net](https://www.smarty.net/download.php).
2. Delete the contents of `smarty_sources`.
3. Copy all content from `Smarty-X.x/libs` into the `smarty_sources` folder.

## History

### v3.0.1

- #683 PHP 8.6 support

### v3.0.0

- PHP 8.5 support task/610-php-85-support
- Upgrade to Smarty v5.9.5
- Revised Smarty wrapper classes

### v2.0.4

- #490 added autoloader config file (enhancement)

### v2.0.3

- PHP 8.4 support feature/529

Further version history is not available.
