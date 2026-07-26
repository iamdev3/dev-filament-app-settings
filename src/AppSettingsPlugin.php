<?php

namespace DevB\FilamentAppSettings;

use Closure;
use DevB\FilamentAppSettings\Helpers\FormFieldBuilder;
use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Pages\AppSettings;
use DevB\FilamentAppSettings\Resources\AppSettingResource;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AppSettingsPlugin implements Plugin
{
    protected string $navigationGroup = 'Settings';

    protected string $navigationIcon = 'heroicon-o-cog';

    protected bool $syncMailToEnv = false;

    protected bool $managePanelAppearance = true;

    protected ?Closure $localeResolver = null;

    protected string $configOutputPath = '';

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'devb-app-settings';
    }

    public function register(Panel $panel): void
    {
        // Bind as singleton so models/helpers can resolve plugin config without coupling to Filament facade
        app()->instance(static::class, $this);

        // Push config statics into models before panel boots
        AppSetting::setConfigOutputPath(
            $this->configOutputPath ?: config_path('dev_settings.php')
        );
        AppSetting::setSyncMailToEnv($this->syncMailToEnv);

        if ($this->managePanelAppearance) {
            $this->applyManagedPanelSettings($panel);
        }


        $panel
            ->pages([AppSettings::class])
            ->resources([
                AppSettingResource::class,
                AppSettingSectionResource::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        if ($this->localeResolver !== null) {
            FormFieldBuilder::setLocaleResolver($this->localeResolver);
        }
    }
    // Fluent configuration

    public function navigationGroup(string $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationIcon(string $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    /** Opt-in: write mail settings back to .env on save */
    public function syncMailToEnv(bool $sync = true): static
    {
        $this->syncMailToEnv = $sync;

        return $this;
    }

    /** Opt out if the host app wants to configure Filament panel appearance manually. */
    public function managePanelAppearance(bool $manage = true): static
    {
        $this->managePanelAppearance = $manage;

        return $this;
    }

    /**
     * Provide a closure that returns a Collection (with code/name/direction attributes)
     * or an associative array ['code' => 'Label'] of enabled locales.
     *
     * Example (with Language model):
     *   ->localeResolver(fn () => Language::where('is_enabled', true)->orderBy('name')->get(['code','name','direction']))
     */
    public function localeResolver(Closure $resolver): static
    {
        $this->localeResolver = $resolver;

        return $this;
    }

    /** Override where the generated runtime config is written. Defaults to config_path('dev_settings.php'). */
    public function configOutputPath(string $path): static
    {
        $this->configOutputPath = $path;

        return $this;
    }
    // Getters

    public function getNavigationGroup(): string
    {
        return $this->navigationGroup;
    }

    public function getNavigationIcon(): string
    {
        return $this->navigationIcon;
    }

    protected function applyManagedPanelSettings(Panel $panel): void
    {
        if ($primaryColor = $this->managedSetting('primary_color')) {
            $panel->colors([
                'primary' => $primaryColor,
            ]);
        }

        if ($this->managedSetting('panel_layout') === 'topbar') {
            $panel->topNavigation();
        }

        match ($this->managedSetting('sidebar_desktop_mode')) {
            'collapsible' => $panel->sidebarCollapsibleOnDesktop(),
            'fully_collapsible' => $panel->sidebarFullyCollapsibleOnDesktop(),
            default => null,
        };

        if ($font = $this->managedSetting('font_family')) {
            $panel->font($font);
        }

        if ($brandName = $this->managedSetting('app_name')) {
            $panel->brandName($brandName);
        }

        if ($brandLogo = $this->managedFileUrl('app_logo')) {
            $panel->brandLogo($brandLogo);
        }

        if ($brandLogoHeight = $this->managedSetting('brand_logo_height')) {
            $panel->brandLogoHeight($brandLogoHeight);
        }

        if ($favicon = $this->managedFileUrl('app_favicon')) {
            $panel->favicon($favicon);
        }

        match ($this->managedSetting('dark_mode')) {
            'enabled' => $panel->darkMode(true),
            'disabled' => $panel->darkMode(false),
            default => null,
        };
    }

    protected function managedSetting(string $key): mixed
    {
        $value = AppSetting::getValueSafely($key);

        if (blank($value) || $value === 'default') {
            return null;
        }

        return $value;
    }

    protected function managedFileUrl(string $key): ?string
    {
        $path = $this->managedSetting($key);

        if (is_array($path)) {
            $path = reset($path) ?: null;
        }

        if (! is_string($path) || blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        $record = AppSetting::getRecordSafely($key);
        $disk = $record?->meta['disk'] ?? 'public';

        try {
            return Storage::disk($disk)->url($path);
        } catch (Throwable) {
            return null;
        }
    }
}
