# devb/filament-app-settings

A reusable Filament 5 plugin that gives any Laravel 13 + Filament 5 project a fully database-driven settings page with dynamic fields, sections, and optional multilanguage support.

---

## Table of Contents

1. [What this plugin gives you](#what-this-plugin-gives-you)
2. [Installation](#installation)
3. [Setup](#setup)
4. [Configuration reference](#configuration-reference)
5. [Reading settings in your app](#reading-settings-in-your-app)
6. [Adding the Language / multilang hook](#adding-the-language--multilang-hook)
7. [Customising default sections and fields](#customising-default-sections-and-fields)
8. [Publishing to GitHub and using it in other projects](#publishing-to-github-and-using-it-in-other-projects)
9. [How this plugin was built — developer notes](#how-this-plugin-was-built--developer-notes)
10. [Building another Filament 5 plugin — the checklist](#building-another-filament-5-plugin--the-checklist)

---

## What this plugin gives you

- A **Settings page** in the Filament panel with dynamic tabs, one tab per section
- **12 field types**: text, email, password, number, textarea, richtext, color, select, multi-select, toggle, radio, image
- **Multilanguage field types** (`multilang_text_input`, `multilang_textarea`) — activated only when you provide a locale resolver
- An **"Add Setting Field"** modal so admins can create new settings on the fly
- A **Setting Fields resource** (hidden from nav by default) so you can inspect, edit, duplicate, or delete any field
- A **Setting Sections resource** (hidden from nav, linked from the settings page) to manage section metadata
- A **generated runtime config file** (`config/app_settings.php`) so the rest of your app can read settings with `config('app_settings.general_settings.app_email')`
- Optional **.env mail sync** — when enabled, saving mail settings also updates your `.env` immediately

---

## Installation

### Option A — install from GitHub (production / other projects)

```bash
composer require devb/filament-app-settings
```

> Once the package is pushed to GitHub and tagged, this is how every new project installs it.

### Option B — local path during development

This is how **vendisync** uses it while you are actively developing the plugin.

In `vendisync/composer.json` add a `repositories` block pointing to the sibling folder:

```json
"repositories": [
    {
        "type": "path",
        "url": "../filament-app-settings",
        "options": { "symlink": true }
    }
],
"minimum-stability": "dev",
"prefer-stable": true
```

Then require it:

```json
"require": {
    "devb/filament-app-settings": "*"
}
```

Run:

```bash
composer update devb/filament-app-settings
```

Composer will create a symlink from `vendor/devb/filament-app-settings` → `../filament-app-settings`.
Any change you make in the plugin folder is immediately reflected — no re-install needed.

---

## Setup

### 1. Run migrations

```bash
php artisan migrate
```

This creates two tables: `app_settings` and `app_setting_sections`.

### 2. Register the plugin in your Filament panel provider

Open `app/Providers/Filament/AdminPanelProvider.php` (or whichever panel you use) and add:

```php
use DevB\FilamentAppSettings\AppSettingsPlugin;

->plugins([
    AppSettingsPlugin::make(),
])
```

That is the minimum. The settings page will appear under the **Settings** nav group.

### 3. First page load seeds defaults

When the Settings page opens for the first time, it automatically seeds the default sections and fields defined in `config/filament-app-settings.php`. No seeder command needed.

---

## Configuration reference

All configuration is done fluently on the plugin instance.

```php
AppSettingsPlugin::make()
    // Change the navigation group label (default: 'Settings')
    ->navigationGroup('System')

    // Change the navigation icon (default: 'heroicon-o-cog')
    ->navigationIcon('heroicon-o-wrench-screwdriver')

    // Opt-in: write mail fields back to .env when settings are saved
    ->syncMailToEnv()

    // Override where the generated runtime config is written
    // Default: config_path('app_settings.php')
    ->configOutputPath(config_path('my_app_settings.php'))

    // Hook in your Language model so multilang fields work
    ->localeResolver(fn () => \App\Models\Language::where('is_enabled', true)
        ->orderBy('name')
        ->get(['code', 'name', 'direction']))
```

---

## Reading settings in your app

After saving, the plugin writes all settings to `config/app_settings.php` grouped by their section key.

Read them anywhere:

```php
config('dev_settings.general_settings.app_name')
config('dev_settings.mail.MAIL_HOST')
config('dev_settings.appearance.primary_color')
```

You can also query directly:

```php
use DevB\FilamentAppSettings\Models\AppSetting;

AppSetting::get('app_name');           // returns value or null
AppSetting::get('app_name', 'MyApp'); // returns value or default
```

---

## Adding the Language / multilang hook

If your project has a `Language` model with `code`, `name`, and `direction` columns, enable multilanguage fields like this:

```php
AppSettingsPlugin::make()
    ->localeResolver(fn () => \App\Models\Language::where('is_enabled', true)
        ->orderBy('name')
        ->get(['code', 'name', 'direction']))
```

Without this, the plugin falls back to the app's single locale (`config('app.locale')`), and `multilang_text_input` / `multilang_textarea` fields still work — they just show one locale tab.

If your Language model has different column names, return a plain array instead:

```php
->localeResolver(fn () => ['en' => 'English', 'ar' => 'Arabic'])
```

In this case all directions default to `ltr`.

---

## Customising default sections and fields

Publish the config file:

```bash
php artisan vendor:publish --tag=filament-app-settings-config
```

This copies `config/filament-app-settings.php` to your project. Edit it to:

- Remove sections or fields you don't need
- Add project-specific default fields
- Change labels, icons, column counts

The seeding uses `firstOrCreate`, so publishing and editing the config only affects rows that don't exist yet. Existing rows are never overwritten.

---

## Publishing to GitHub and using it in other projects

### Push to GitHub

```bash
cd C:\Users\Dev\Herd\filament-app-settings
git init
git add .
git commit -m "initial release"
git remote add origin https://github.com/YOUR-ORG/filament-app-settings.git
git push -u origin main
```

Tag a release so Packagist / composer can resolve versions:

```bash
git tag v1.0.0
git push --tags
```

### Submit to Packagist (optional but recommended)

Go to packagist.org, log in, and submit `https://github.com/YOUR-ORG/filament-app-settings`.
After that, any project can install it with `composer require devb/filament-app-settings`.

### Switch vendisync from local path to GitHub

Once the package is on GitHub, remove the `repositories` block from vendisync's `composer.json` and change the require version:

```json
"devb/filament-app-settings": "^1.0"
```

Then:

```bash
composer update devb/filament-app-settings
```

---

## How this plugin was built — developer notes

This section explains the architecture decisions so you can maintain or extend the plugin confidently.

### The anatomy

A Filament 5 plugin is two things working together:

| File | Role |
|---|---|
| `AppSettingsPlugin.php` | Tells Filament what pages/resources to add to the panel and holds all user-facing configuration |
| `AppSettingsServiceProvider.php` | Tells Laravel where the views, migrations, and publishable config live |

Everything else — models, helpers, pages, resources — is standard Laravel / Filament code with the plugin's namespace instead of `App\`.

### How the Plugin class works

The `Plugin` class implements `Filament\Contracts\Plugin`, which requires three methods:

```php
// A unique string ID — used internally by Filament
public function getId(): string

// Called when the panel is being built — add pages/resources here
public function register(Panel $panel): void

// Called after all plugins are registered — safe to read other plugin state here
public function boot(Panel $panel): void
```

In `register()` this plugin does two things beyond adding pages and resources:
1. Registers itself as a singleton in the Laravel container (`app()->instance(static::class, $this)`) so models and helpers can call `app(AppSettingsPlugin::class)` to read config without being tightly coupled to Filament's facade.
2. Pushes the `configOutputPath` and `syncMailToEnv` flag into static properties on the `AppSetting` model. Models can't safely call the container in all contexts, so static injection avoids that problem.

### How navigation group / icon is configured at runtime

Static properties on Filament pages and resources are resolved at class load time, so you cannot set them from a constructor. The solution is to override the static getter methods instead:

```php
// In AppSettings page and both resources:
public static function getNavigationGroup(): ?string
{
    return app(AppSettingsPlugin::class)->getNavigationGroup();
}
```

This runs at render time, after the container has the plugin singleton, so the user's `->navigationGroup('System')` call is picked up correctly.

### How the Language / locale dependency was removed

The original `FormFieldBuilder` called `Language::query()` directly. The plugin cannot depend on a model that only exists in specific projects.

The solution is a **resolver callback** — a `Closure` the host app provides:

```php
// Host app provides this:
->localeResolver(fn () => Language::where('is_enabled', true)->get(['code','name','direction']))

// Plugin stores it as a static on FormFieldBuilder:
public static function setLocaleResolver(?Closure $resolver): void

// Plugin calls it in boot():
FormFieldBuilder::setLocaleResolver($this->localeResolver);
```

`FormFieldBuilder::getEnabledLocales()` then calls the closure if one was set, or falls back to a single locale. This way the plugin has zero knowledge of the `Language` model but supports it fully when one is provided.

### Why config reading uses `filament-app-settings.*` not `app-settings.*`

The original project used `config('app-settings.default_fields')`. In a plugin, config keys must be namespaced to avoid collisions with other packages. The ServiceProvider merges the config under the `filament-app-settings` key, and both models now read from `config('filament-app-settings.default_fields')`.

### The two config files explained

This plugin generates a second config file at runtime:

| File | Purpose | Who controls it |
|---|---|---|
| `config/filament-app-settings.php` | Default section and field definitions | Developer (publishable) |
| `config/app_settings.php` | Generated from saved DB values | Plugin (auto-generated on save) |

The second file is what the rest of your app reads with `config('app_settings.*')`. Never commit it — add it to `.gitignore`.

---

## Building another Filament 5 plugin — the checklist

Follow these steps when starting a new plugin from scratch.

### Step 1 — Create the package directory

```
my-plugin/
├── composer.json
├── src/
│   ├── MyPlugin.php              ← required
│   └── MyPluginServiceProvider.php  ← required
├── config/          (optional, if you have publishable config)
├── database/        (optional, if you have migrations)
└── resources/views/ (optional, if you have Blade views)
```

### Step 2 — Write composer.json

Three things matter most:

```json
{
    "name": "your-vendor/your-package",
    "type": "library",
    "autoload": {
        "psr-4": {
            "YourVendor\\YourPackage\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "YourVendor\\YourPackage\\YourPluginServiceProvider"
            ]
        }
    }
}
```

The `extra.laravel.providers` key makes Laravel auto-discover and register your ServiceProvider — no manual step needed in the host app.

### Step 3 — Write the Plugin class

```php
namespace YourVendor\YourPackage;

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
        return 'your-vendor-my-plugin'; // must be globally unique
    }

    public function register(Panel $panel): void
    {
        // Add pages, resources, widgets, themes — anything Filament supports
        $panel
            ->pages([MyPage::class])
            ->resources([MyResource::class]);
    }

    public function boot(Panel $panel): void
    {
        // Runs after all plugins are registered
        // Safe to call other plugins or resolve services here
    }
}
```

### Step 4 — Write the ServiceProvider

```php
namespace YourVendor\YourPackage;

use Illuminate\Support\ServiceProvider;

class MyPluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge publishable config into the container
        $this->mergeConfigFrom(__DIR__.'/../config/my-plugin.php', 'my-plugin');
    }

    public function boot(): void
    {
        // Tell Laravel where views live and what namespace they use
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'my-plugin');

        // Auto-load migrations (host app just runs php artisan migrate)
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Allow host apps to publish config / views
        $this->publishes([
            __DIR__.'/../config/my-plugin.php' => config_path('my-plugin.php'),
        ], 'my-plugin-config');
    }
}
```

### Step 5 — Handle navigation group and icon correctly

Do NOT use static properties if you want them to be configurable by the host app.
Use static getter methods instead:

```php
// Inside your Page or Resource class:
public static function getNavigationGroup(): ?string
{
    return app(MyPlugin::class)->getNavigationGroup();
}

public static function getNavigationIcon(): string|\BackedEnum|null
{
    return app(MyPlugin::class)->getNavigationIcon();
}
```

And in the Plugin class hold the values:

```php
protected string $navigationGroup = 'My Plugin';

public function navigationGroup(string $group): static
{
    $this->navigationGroup = $group;
    return $this;
}

public function getNavigationGroup(): string
{
    return $this->navigationGroup;
}
```

### Step 6 — Reference views using the vendor namespace

When the ServiceProvider loads views with namespace `my-plugin`, every Blade reference must use that prefix:

```php
// In your Page class:
protected string $view = 'my-plugin::pages.my-page';
```

Host apps can override the view by publishing it and editing the copy in `resources/views/vendor/my-plugin/`.

### Step 7 — Remove project-specific dependencies

Before extracting anything into a plugin, ask for each class it uses:
> "Does this class exist in every Laravel project, or only in this one?"

If the answer is "only in this one", replace it with one of:
- A **callback / closure** (best for simple data: locale lists, option arrays)
- A **contract / interface** (best for complex behaviour with multiple methods)
- A **config value** (best for simple scalar settings)

Example pattern for a callback:

```php
// Plugin class
protected ?Closure $myResolver = null;

public function myResolver(Closure $resolver): static
{
    $this->myResolver = $resolver;
    return $this;
}

// In boot():
MyHelper::setResolver($this->myResolver);

// In MyHelper:
protected static ?Closure $resolver = null;

public static function setResolver(?Closure $r): void
{
    static::$resolver = $r;
}

protected static function getData(): array
{
    if (static::$resolver !== null) {
        return (static::$resolver)();
    }
    return []; // safe default
}
```

### Step 8 — Test with a path repository during development

In the host app's `composer.json`:

```json
"repositories": [
    {
        "type": "path",
        "url": "../my-plugin",
        "options": { "symlink": true }
    }
],
"minimum-stability": "dev"
```

```bash
composer require your-vendor/my-plugin:*
```

Changes in the plugin folder are instantly live. No re-install needed.

### Step 9 — Ship it

```bash
cd ../my-plugin
git init && git add . && git commit -m "initial release"
git remote add origin https://github.com/YOUR-ORG/my-plugin.git
git push -u origin main
git tag v1.0.0 && git push --tags
```

Submit the GitHub URL to packagist.org. Done.

---

### Quick reference — what each file in a Filament plugin does

| File | Required | What it does |
|---|---|---|
| `composer.json` | Yes | Declares the package, namespace, and ServiceProvider |
| `src/MyPlugin.php` | Yes | The Filament plugin contract — registers pages/resources into the panel |
| `src/MyPluginServiceProvider.php` | Yes | The Laravel contract — registers views, migrations, publishable assets |
| `config/my-plugin.php` | Optional | Publishable defaults that the host app can override |
| `database/migrations/*.php` | Optional | Auto-loaded migrations — host app runs `php artisan migrate` |
| `resources/views/**/*.blade.php` | Optional | Views loaded under the plugin's namespace |
| `src/Pages/*.php` | Optional | Filament pages added in `Plugin::register()` |
| `src/Resources/*.php` | Optional | Filament resources added in `Plugin::register()` |
