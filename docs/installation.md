# Installation and Verification

This guide explains how to install `devb/filament-app-settings` into a Laravel + Filament project and verify that Laravel, Composer, migrations, and Filament all see the package correctly.

## Version Lines

Use the version line that matches the host app:

| Host app stack | Package version |
|---|---|
| Laravel 12 + Filament 4 | `^1.0` |
| Laravel 13 + Filament 5 | `^2.0` |

The `main` branch is the Filament 5 line. The `filament-4` branch is the Filament 4 line.

## Install From GitHub

If the package is not on Packagist yet, Composer needs an explicit repository entry:

```bash
composer config repositories.filament-app-settings vcs https://github.com/iamdev3/dev-filament-app-settings
```

Then require the correct version:

```bash
composer require devb/filament-app-settings:^2.0
```

For a Filament 4 project:

```bash
composer require devb/filament-app-settings:^1.0
```

## Install From Local Path During Development

When the package folder is next to the host app:

```bash
composer config repositories.filament-app-settings path ../filament-app-settings
composer require devb/filament-app-settings:*@dev
```

For active package development, prefer a symlink path repository:

```json
"repositories": {
    "filament-app-settings": {
        "type": "path",
        "url": "../filament-app-settings",
        "options": {
            "symlink": true
        }
    }
}
```

## Register In Filament

In the host app's panel provider, usually `app/Providers/Filament/AdminPanelProvider.php`:

```php
use DevB\FilamentAppSettings\AppSettingsPlugin;

$panel
    ->plugins([
        AppSettingsPlugin::make(),
    ]);
```

Optional configuration:

```php
AppSettingsPlugin::make()
    ->navigationGroup('System')
    ->navigationIcon('heroicon-o-cog-6-tooth')
    ->configOutputPath(config_path('dev_settings.php'));
```

## Run Migrations

The package service provider loads migrations from the package:

```php
$this->loadMigrationsFrom(__DIR__.'/../database/migrations');
```

That means migration files do not need to appear in the host app's `database/migrations` folder.

Check status:

```bash
php artisan migrate:status
```

Expected pending migration before install:

```text
2024_01_01_000000_create_app_settings_tables  Pending
```

Run:

```bash
php artisan migrate
```

The migration creates:

- `dev_settings`
- `dev_setting_sections`

## Verify Package Discovery

Confirm Composer installed the package:

```bash
composer show devb/filament-app-settings
composer show devb/filament-app-settings --path
```

Confirm Laravel discovered the service provider:

```bash
php artisan package:discover
```

Laravel stores package discovery data in:

```text
bootstrap/cache/packages.php
```

Expected provider:

```php
DevB\FilamentAppSettings\AppSettingsServiceProvider::class
```

## Verify Publishable Files

List publishable package assets:

```bash
php artisan vendor:publish --list
```

Expected tags:

- `filament-app-settings-config`
- `filament-app-settings-views`

Publish config only when the host app needs custom defaults:

```bash
php artisan vendor:publish --tag=filament-app-settings-config
```

Publish views only when the host app needs to override the package Blade file:

```bash
php artisan vendor:publish --tag=filament-app-settings-views
```

## Common Problems

### Composer says the package cannot be found

The package is not on Packagist or the host app does not have the VCS repository entry.

Add:

```bash
composer config repositories.filament-app-settings vcs https://github.com/iamdev3/dev-filament-app-settings
```

### Composer reports the wrong PHP version

The web server can use one PHP version while terminal Composer uses another. Check:

```bash
php -v
composer -V
```

Run Composer through the correct PHP binary when needed.

### Migration is pending but tables do not exist

This is normal before migration. Run:

```bash
php artisan migrate
```

### Settings page does not show in Filament

Check that `AppSettingsPlugin::make()` is registered in the panel provider and clear caches:

```bash
php artisan optimize:clear
```
