# devb/filament-app-settings

A Filament settings plugin for database-driven application settings.

Current release lines:

- `^1.0`: Filament 4 / Laravel 12 line.
- `^2.0`: Filament 5 / Laravel 13 line.

The `main` branch tracks the Filament 5 line. The `filament-4` branch tracks the Filament 4 line.

## Features

- Filament settings page with dynamic tabs, one tab per section.
- Configurable setting sections and fields stored in the database.
- Field types: text, email, password, number, textarea, richtext, color, select, multi-select, toggle, radio, image, multilingual text input, and multilingual textarea.
- Optional automatic Filament panel appearance management for color, layout, font, brand name, logo, favicon, and dark mode.
- Hidden Filament resources for managing setting fields and setting sections.
- Generated runtime config file, defaulting to `config/dev_settings.php`.
- Optional mail setting sync back to `.env`.
- Publishable config and views.

## Installation

If the package is not on Packagist yet, add the GitHub repository to the host app:

```bash
composer config repositories.filament-app-settings vcs https://github.com/iamdev3/dev-filament-app-settings
```

Install the correct version line:

```bash
# Filament 5 / Laravel 13
composer require devb/filament-app-settings:^2.0

# Filament 4 / Laravel 12
composer require devb/filament-app-settings:^1.0
```

Run the package migration:

```bash
php artisan migrate
```

Register the plugin in your Filament panel provider:

```php
use DevB\FilamentAppSettings\AppSettingsPlugin;

$panel
    ->plugins([
        AppSettingsPlugin::make(),
    ]);
```

Clear caches if needed:

```bash
php artisan optimize:clear
```

## Documentation

- [Installation and verification](docs/installation.md)
- [Usage guide](docs/usage.md)
- [Architecture and data flow](docs/architecture.md)
- [Plugin development notes](docs/plugin-development.md)

## Quick Usage

After installing, visit the Filament panel and open the App Settings page. On first load, the plugin seeds default sections and fields from `config/filament-app-settings.php`.

Read saved settings through the generated config file:

```php
config('dev_settings.general_settings.app_name');
config('dev_settings.mail.MAIL_HOST');
config('dev_settings.appearance.primary_color');
```

Or read directly from the model:

```php
use DevB\FilamentAppSettings\Models\AppSetting;

AppSetting::get('app_name');
AppSetting::get('app_name', 'Default Name');
```

## Configuration

Configure the plugin fluently when registering it:

```php
AppSettingsPlugin::make()
    ->navigationGroup('System')
    ->navigationIcon('heroicon-o-wrench-screwdriver')
    ->configOutputPath(config_path('dev_settings.php'))
    ->managePanelAppearance()
    ->syncMailToEnv()
    ->localeResolver(fn () => [
        'en' => 'English',
        'gu' => 'Gujarati',
    ]);
```

Panel appearance management is enabled by default. To keep all Filament panel styling in the host app's panel provider, disable it:

```php
AppSettingsPlugin::make()
    ->managePanelAppearance(false);
```

Publish the default config only when the host app needs to customize seeded sections or fields:

```bash
php artisan vendor:publish --tag=filament-app-settings-config
```

Publish views only when the host app needs to override the settings page Blade file:

```bash
php artisan vendor:publish --tag=filament-app-settings-views
```

## Tables

The package migration creates:

- `dev_settings`
- `dev_setting_sections`

Package migrations are loaded from the package by `loadMigrationsFrom()`. They are not copied into the host app unless you manually publish or copy them, which is not required.

## License

MIT
