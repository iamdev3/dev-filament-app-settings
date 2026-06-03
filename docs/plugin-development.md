# Plugin Development Notes

This document captures the package patterns used by `devb/filament-app-settings` so future plugins can follow the same structure.

## Recommended Package Structure

```text
my-plugin/
|-- composer.json
|-- config/
|   `-- my-plugin.php
|-- database/
|   `-- migrations/
|-- resources/
|   `-- views/
|-- src/
|   |-- MyPlugin.php
|   |-- MyPluginServiceProvider.php
|   |-- Models/
|   |-- Pages/
|   `-- Resources/
`-- docs/
```

## Composer Requirements

The package must define:

- package name
- package type
- PHP/framework dependencies
- PSR-4 namespace
- Laravel auto-discovery provider

Example:

```json
{
    "name": "vendor/my-plugin",
    "type": "library",
    "require": {
        "php": "^8.3",
        "filament/filament": "^5.0",
        "laravel/framework": "^13.0"
    },
    "autoload": {
        "psr-4": {
            "Vendor\\MyPlugin\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Vendor\\MyPlugin\\MyPluginServiceProvider"
            ]
        }
    }
}
```

## Service Provider Responsibilities

Use the service provider for Laravel-level package registration:

- merge config
- load views
- load migrations
- publish config
- publish views/assets

Example:

```php
public function register(): void
{
    $this->mergeConfigFrom(__DIR__.'/../config/my-plugin.php', 'my-plugin');
}

public function boot(): void
{
    $this->loadViewsFrom(__DIR__.'/../resources/views', 'my-plugin');
    $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

    $this->publishes([
        __DIR__.'/../config/my-plugin.php' => config_path('my-plugin.php'),
    ], 'my-plugin-config');
}
```

## Filament Plugin Responsibilities

Use the Filament plugin class for panel-level registration:

- pages
- resources
- widgets
- render hooks
- plugin-specific panel configuration

Example:

```php
use Filament\Contracts\Plugin;
use Filament\Panel;

class MyPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'vendor-my-plugin';
    }

    public function register(Panel $panel): void
    {
        app()->instance(static::class, $this);

        $panel
            ->pages([
                MyPage::class,
            ])
            ->resources([
                MyResource::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
```

## Runtime Configuration Pattern

When the host app needs to configure navigation, labels, paths, or callbacks:

1. Store values on the plugin instance.
2. Bind the plugin instance in the container.
3. Read the values through getter methods.

Avoid hardcoding project-specific classes in a reusable plugin.

## Avoid Project-Specific Dependencies

Before extracting code into a package, check every dependency:

```text
Does this class exist in every app that will install the package?
```

If not, replace it with:

- config value
- closure resolver
- contract/interface
- publishable class stub

This package uses a `localeResolver()` closure instead of depending on a host app `Language` model.

## Versioning Strategy

Keep incompatible Filament versions on separate release lines:

- `v1.x`: Filament 4 / Laravel 12
- `v2.x`: Filament 5 / Laravel 13

Use branches:

- `filament-4`
- `main`

Tag stable releases:

```bash
git tag v1.0.0
git tag v2.0.0
git push origin v1.0.0 v2.0.0
```

## Local Development Workflow

Use a path repository in a host app:

```bash
composer config repositories.my-plugin path ../my-plugin
composer require vendor/my-plugin:*@dev
```

Use a VCS repository when testing GitHub resolution:

```bash
composer config repositories.my-plugin vcs https://github.com/vendor/my-plugin
composer require vendor/my-plugin:^1.0
```

## Release Checklist

Before tagging a release:

1. Run `composer validate --strict`.
2. Run PHP syntax checks or tests in a compatible host app.
3. Confirm package discovery works.
4. Confirm migrations appear in `php artisan migrate:status`.
5. Confirm publish tags appear in `php artisan vendor:publish --list`.
6. Confirm plugin registration shows pages/resources in Filament.
7. Update README and docs.
8. Commit, tag, and push.

## Packagist

GitHub alone is not enough for Composer package discovery unless each host app adds a VCS repository entry.

For normal installs:

1. Submit the GitHub repo to Packagist.
2. Enable GitHub hook or Packagist auto-update.
3. Install by package name without a custom repository entry.

After Packagist setup:

```bash
composer require vendor/my-plugin:^1.0
```
