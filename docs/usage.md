# Usage Guide

This guide explains how to use the settings plugin after it is installed.

## First Page Load

Open the Filament panel and visit the App Settings page.

On first load, the page calls:

- `AppSettingSection::seedDefaults()`
- `AppSetting::seedDefaults()`

Defaults come from:

```text
config/filament-app-settings.php
```

If the host app has not published this config, Laravel uses the package config from `vendor/devb/filament-app-settings/config/filament-app-settings.php`.

## Default Sections

The package ships with these default sections:

- `general_settings`
- `appearance`
- `mail`

Sections are stored in:

```text
dev_setting_sections
```

Important section fields:

- `key`
- `title`
- `description`
- `icon`
- `columns`
- `is_custom`
- `is_protected`
- `sort_order`

## Default Fields

Fields are stored in:

```text
dev_settings
```

Important setting fields:

- `key`
- `value`
- `group`
- `type`
- `meta`
- `is_translatable`
- `is_custom`
- `is_protected`
- `sort_order`

The `group` field links a setting to a section by matching:

```text
dev_settings.group = dev_setting_sections.key
```

## Supported Field Types

- `text`
- `email`
- `password`
- `number`
- `textarea`
- `richtext`
- `color`
- `select`
- `multi-select`
- `toggle`
- `radio`
- `image`
- `multilang_text_input`
- `multilang_textarea`

## Reading Settings

When settings are saved, the package writes a generated runtime config file.

Default path:

```text
config/dev_settings.php
```

Read settings like this:

```php
config('dev_settings.general_settings.app_name');
config('dev_settings.general_settings.app_email');
config('dev_settings.appearance.primary_color');
config('dev_settings.mail.MAIL_HOST');
```

You can also query the model directly:

```php
use DevB\FilamentAppSettings\Models\AppSetting;

AppSetting::get('app_name');
AppSetting::get('app_name', 'Default Name');
```

## Managed Filament Panel Appearance

The plugin can apply selected saved settings directly to the Filament panel. This is enabled by default when the plugin is registered.

Managed settings include:

- `general_settings.app_name` for `brandName()`
- `general_settings.app_logo` for `brandLogo()`
- `general_settings.app_favicon` for `favicon()`
- `general_settings.brand_logo_height` for `brandLogoHeight()`
- `appearance.primary_color` for `colors(['primary' => ...])`
- `appearance.panel_layout` for `topNavigation()`
- `appearance.sidebar_desktop_mode` for `sidebarCollapsibleOnDesktop()` or `sidebarFullyCollapsibleOnDesktop()`
- `appearance.font_family` for `font()`
- `appearance.dark_mode` for `darkMode()`

Settings with an empty value, or a value of `default`, do not call a Filament panel method. Filament's own default behavior remains in control.

To opt out and keep panel appearance fully manual:

```php
AppSettingsPlugin::make()
    ->managePanelAppearance(false);
```

Image settings store upload paths. The plugin resolves logo and favicon URLs from the image field's configured disk, defaulting to the `public` disk and `settings` directory.

## Adding Fields From Admin

The App Settings page includes an Add Setting Field action.

Admins can:

- Add a field to an existing section.
- Create a new section and add the field to it.
- Configure labels, placeholders, helper text, defaults, and type-specific options.

Select and radio options use one item per line:

```text
draft|Draft
published|Published
archived|Archived
```

If no pipe is used, the same value is used as key and label:

```text
Small
Medium
Large
```

## Managing Fields

The Manage Fields action opens the hidden Setting Fields resource.

Use it to:

- Inspect existing setting rows.
- Edit field metadata.
- Duplicate a field.
- Delete custom fields.

Protected fields are system-controlled and should not be structurally edited by normal admins.

## Managing Sections

The Manage Sections action opens the hidden Setting Sections resource.

Use it to control:

- Tab title.
- Tab description.
- Heroicon icon.
- Column count.
- Sort order.

Section keys should be changed carefully because settings are linked by `group`, not a numeric foreign key.

## Multilingual Fields

The plugin has no hard dependency on a `Language` model. The host app can provide a locale resolver:

```php
AppSettingsPlugin::make()
    ->localeResolver(fn () => [
        'en' => 'English',
        'gu' => 'Gujarati',
    ]);
```

For a model-based resolver:

```php
AppSettingsPlugin::make()
    ->localeResolver(fn () => \App\Models\Language::query()
        ->where('is_enabled', true)
        ->orderBy('name')
        ->get(['code', 'name', 'direction']));
```

If no resolver is provided, the plugin falls back to the host app's `config('app.locale')`.

## Mail Sync

Mail sync is off by default.

Enable it explicitly:

```php
AppSettingsPlugin::make()
    ->syncMailToEnv();
```

When enabled, saving settings writes selected mail values back to `.env`:

- `MAIL_MAILER`
- `MAIL_HOST`
- `MAIL_PORT`
- `MAIL_USERNAME`
- `MAIL_PASSWORD`
- `MAIL_FROM_ADDRESS`

Use this carefully in production because it changes the host app environment file.

## Customizing Defaults

Publish config:

```bash
php artisan vendor:publish --tag=filament-app-settings-config
```

Then edit:

```text
config/filament-app-settings.php
```

The seed logic uses `firstOrCreate`, so published config changes only create missing rows. Existing rows are not overwritten.

## Overriding The Generated Config Path

Default:

```php
config_path('dev_settings.php')
```

Override:

```php
AppSettingsPlugin::make()
    ->configOutputPath(config_path('my_settings.php'));
```
