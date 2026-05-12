<?php

namespace DevB\FilamentAppSettings\Models;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use DevB\FilamentAppSettings\Models\AppSettingSection;

class AppSetting extends Model
{
    protected $table = 'dev_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
        'is_translatable' => 'boolean',
        'is_custom' => 'boolean',
        'is_protected' => 'boolean',
    ];

    // ── Plugin config injected by AppSettingsPlugin::register() ───────────

    protected static string $configOutputPath = '';

    protected static bool $syncMailToEnv = false;

    public static function setConfigOutputPath(string $path): void
    {
        static::$configOutputPath = $path;
    }

    public static function setSyncMailToEnv(bool $sync): void
    {
        static::$syncMailToEnv = $sync;
    }

    // ── Relations ─────────────────────────────────────────────────────────

    public function section()
    {
        return $this->belongsTo(AppSettingSection::class, 'group', 'key');
    }

    // ── Accessors ─────────────────────────────────────────────────────────

    public static function get(string $key, $default = null)
    {
        $setting = self::where('key', $key)->first();

        return $setting ? $setting->getRuntimeValue() : $default;
    }

    public static function set(string $key, $value, string $group = 'default'): self
    {
        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );
    }

    public static function getAvailableSections(): array
    {
        return AppSettingSection::orderBy('sort_order')
            ->pluck('title', 'key')
            ->toArray();
    }

    // ── Config generation ─────────────────────────────────────────────────

    public static function generateConfig(): void
    {
        $allSettings = self::all();
        $groupSettings = [];

        foreach ($allSettings as $setting) {
            $group = $setting->group ?? 'default';
            $groupSettings[$group][$setting->key] = $setting->getRuntimeValue();
        }

        $configPath = static::$configOutputPath ?: config_path('dev_settings.php');

        File::put($configPath, "<?php\n\nreturn ".var_export($groupSettings, true).";\n");

        if (static::$syncMailToEnv) {
            self::updateEnvironmentVariables($groupSettings['mail'] ?? []);
        }

        Artisan::call('config:clear');

        Notification::make()
            ->title('Settings Config Updated')
            ->body('dev_settings.php regenerated and config cache cleared.')
            ->info()
            ->send();
    }

    protected static function updateEnvironmentVariables(array $mailSettings): void
    {
        $mailEnvVars = [
            'MAIL_MAILER',
            'MAIL_HOST',
            'MAIL_PORT',
            'MAIL_USERNAME',
            'MAIL_PASSWORD',
            'MAIL_FROM_ADDRESS',
        ];

        $envPath = base_path('.env');

        if (! File::exists($envPath)) {
            return;
        }

        $envContent = File::get($envPath);

        foreach ($mailEnvVars as $envVar) {
            if (! isset($mailSettings[$envVar])) {
                continue;
            }

            $escaped = self::escapeEnvValue($mailSettings[$envVar]);

            if (preg_match("/^{$envVar}=.*/m", $envContent)) {
                $envContent = preg_replace("/^{$envVar}=.*/m", "{$envVar}={$escaped}", $envContent);
            } else {
                $envContent .= "\n{$envVar}={$escaped}";
            }
        }

        File::put($envPath, $envContent);
    }

    protected static function escapeEnvValue(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        if (preg_match('/\s|[#\$\\"\'`]/', $value)) {
            return '"'.str_replace('"', '\"', $value).'"';
        }

        return $value;
    }

    // ── Seeding ───────────────────────────────────────────────────────────

    public static function seedDefaults(): void
    {
        $defaults = config('filament-app-settings.default_fields', []);

        foreach ($defaults as $key => $config) {
            $isTranslatable = self::isTranslatableType($config['type'] ?? 'text');

            self::firstOrCreate(
                ['key' => $key],
                [
                    'value' => self::prepareValueForStorage($config['default'] ?? null, $isTranslatable),
                    'group' => $config['group'] ?? 'default',
                    'type' => $config['type'] ?? 'text',
                    'meta' => $config,
                    'is_translatable' => $isTranslatable,
                    'is_protected' => $config['is_protected'] ?? true,
                    'sort_order' => $config['sort_order'] ?? 0,
                ]
            );
        }
    }

    // ── Translatable value handling ───────────────────────────────────────

    public function supportsTranslatableValue(): bool
    {
        return self::isTranslatableType($this->type);
    }

    public function getFormValue(): mixed
    {
        if (! $this->supportsTranslatableValue()) {
            return $this->value;
        }

        return self::decodeTranslatableValue($this->value);
    }

    public function getRuntimeValue(): mixed
    {
        if (! $this->supportsTranslatableValue()) {
            return $this->value;
        }

        return self::decodeTranslatableValue($this->value);
    }

    public static function prepareValueForStorage(mixed $value, bool $isTranslatable): mixed
    {
        if (! $isTranslatable) {
            return $value;
        }

        if (is_array($value)) {
            $filtered = array_filter($value, fn ($item) => $item !== null && $item !== '');

            return $filtered === [] ? null : json_encode($filtered, JSON_UNESCAPED_UNICODE);
        }

        if ($value === null || $value === '') {
            return null;
        }

        return json_encode([config('app.locale', 'en') => $value], JSON_UNESCAPED_UNICODE);
    }

    protected static function decodeTranslatableValue(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function isTranslatableType(?string $type): bool
    {
        return in_array($type, ['multilang_text_input', 'multilang_textarea'], true);
    }
}
