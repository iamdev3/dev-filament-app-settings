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

class AppSettingsPlugin implements Plugin
{
    protected string $navigationGroup = 'Settings';

    protected string $navigationIcon = 'heroicon-o-cog';

    protected bool $syncMailToEnv = false;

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

    // ── Fluent configuration ───────────────────────────────────────────────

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

    // ── Getters ────────────────────────────────────────────────────────────

    public function getNavigationGroup(): string
    {
        return $this->navigationGroup;
    }

    public function getNavigationIcon(): string
    {
        return $this->navigationIcon;
    }
}
