# Architecture and Data Flow

This document explains how the package works internally.

## Core Files

```text
composer.json
config/filament-app-settings.php
database/migrations/2024_01_01_000000_create_app_settings_tables.php
resources/views/pages/app-settings.blade.php
src/AppSettingsPlugin.php
src/AppSettingsServiceProvider.php
src/Helpers/FormFieldBuilder.php
src/Models/AppSetting.php
src/Models/AppSettingSection.php
src/Pages/AppSettings.php
src/Resources/AppSettingResource.php
src/Resources/AppSettingSectionResource.php
```

## Service Provider

`AppSettingsServiceProvider` is the Laravel package entry point.

It does four things:

1. Merges package config under the `filament-app-settings` key.
2. Loads package views under the `filament-app-settings` view namespace.
3. Loads package migrations.
4. Registers publishable config and views.

Important methods:

```php
$this->mergeConfigFrom(..., 'filament-app-settings');
$this->loadViewsFrom(..., 'filament-app-settings');
$this->loadMigrationsFrom(...);
$this->publishes(..., 'filament-app-settings-config');
$this->publishes(..., 'filament-app-settings-views');
```

## Filament Plugin

`AppSettingsPlugin` implements `Filament\Contracts\Plugin`.

It registers:

- `DevB\FilamentAppSettings\Pages\AppSettings`
- `DevB\FilamentAppSettings\Resources\AppSettingResource`
- `DevB\FilamentAppSettings\Resources\AppSettingSectionResource`

It also stores runtime configuration:

- navigation group
- navigation icon
- generated config output path
- mail sync flag
- managed panel appearance flag
- locale resolver

The plugin instance is bound into the Laravel container so pages, resources, models, and helpers can read that configuration.

When managed panel appearance is enabled, the plugin reads saved settings safely during panel registration and applies explicit values to the Filament panel. The database is the source of truth. If the settings table is unavailable, the plugin falls back to generated config values and then to doing nothing, allowing Filament defaults to remain active.

## Database Tables

The package creates two tables.

### dev_setting_sections

Stores tab/section metadata.

Important columns:

- `key`
- `title`
- `description`
- `icon`
- `columns`
- `is_custom`
- `is_protected`
- `sort_order`

### dev_settings

Stores individual field definitions and values.

Important columns:

- `key`
- `value`
- `group`
- `type`
- `meta`
- `is_translatable`
- `is_custom`
- `is_protected`
- `sort_order`

## Relationship

The section relationship uses string keys:

```text
dev_settings.group -> dev_setting_sections.key
```

This avoids a numeric foreign key but means section key changes must be handled carefully.

## Runtime Flow

### Page Load

1. `AppSettings::mount()` runs.
2. Default sections are seeded from `config('filament-app-settings.default_sections')`.
3. Default fields are seeded from `config('filament-app-settings.default_fields')`.
4. All settings are loaded from `dev_settings`.
5. Form state is filled with saved values.

Protected default fields also have their metadata synced from package config on page load. Saved setting values are not overwritten.

### Form Rendering

1. `AppSettings::form()` calls `FormFieldBuilder::buildTabsFromDatabase()`.
2. `AppSettingSection::getAllWithSettings()` loads sections and fields.
3. Each section becomes a Filament tab.
4. Each setting type becomes the correct Filament field component.

### Save

1. `AppSettings::save()` gets the form state.
2. Each matching `dev_settings` row is updated.
3. `AppSetting::generateConfig()` rebuilds the runtime config file.
4. Laravel config cache is cleared.
5. Optional mail values are synced to `.env`.

Panel appearance changes are applied on the next request after the generated config is rebuilt and the panel boots again.

### Add Field

1. Header action opens a modal.
2. Modal schema comes from `FormFieldBuilder::getAddFieldSchema()`.
3. The admin chooses an existing section or creates a new section.
4. A new `dev_settings` row is created.
5. Runtime config is regenerated.
6. The page reloads so the new field appears.

## Data Flow

```mermaid
graph TD
    A["config/filament-app-settings.php"] --> B["AppSettingSection::seedDefaults()"]
    A --> C["AppSetting::seedDefaults()"]
    B --> D["dev_setting_sections"]
    C --> E["dev_settings"]
    D --> F["AppSettingSection model"]
    E --> G["AppSetting model"]
    F --> H["FormFieldBuilder"]
    G --> H
    H --> I["AppSettings Filament page"]
    I --> J["filament-app-settings::pages.app-settings"]
    I --> K["AppSetting::generateConfig()"]
    K --> L["config/dev_settings.php"]
    K --> M["Optional .env mail values"]
```

## Generated Config

The generated config file is not the same as the publishable package config.

| File | Purpose |
|---|---|
| `config/filament-app-settings.php` | Default section and field definitions |
| `config/dev_settings.php` | Generated runtime values from the database |

The generated file is written by `AppSetting::generateConfig()`.

Host app code should read runtime values from:

```php
config('dev_settings.group.key');
```

For the plugin's own managed panel appearance, database values are preferred over generated config values so the package does not depend on the generated file being present during first install or package discovery.

## Extension Points

Safe extension points:

- Add default sections or fields in `config/filament-app-settings.php`.
- Add new field rendering behavior in `FormFieldBuilder::renderField()`.
- Add save behavior in `AppSettings::save()` or `AppSetting::generateConfig()`.
- Add plugin configuration methods to `AppSettingsPlugin`.
- Add publishable assets in `AppSettingsServiceProvider`.

## Important Notes

- Package migrations are loaded directly from the package.
- Package config is merged automatically, but not copied unless published.
- Resources are hidden from navigation by default and linked from the App Settings page.
- Protected sections and fields are intended for system-defined defaults.
- Mail sync is opt-in because it writes to `.env`.
