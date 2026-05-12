<?php

namespace DevB\FilamentAppSettings\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class AppSettingSection extends Model
{
    protected $table = 'dev_setting_sections';

    protected $guarded = ['id'];

    protected $casts = [
        'is_custom' => 'boolean',
        'is_protected' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $section): void {
            if ($section->getOriginal('is_protected')) {
                throw ValidationException::withMessages([
                    'section' => 'Protected sections cannot be modified.',
                ]);
            }
        });

        static::deleting(function (self $section): void {
            if ($section->is_protected) {
                throw ValidationException::withMessages([
                    'section' => 'Protected sections cannot be deleted.',
                ]);
            }
        });
    }

    public function settings(): HasMany
    {
        return $this->hasMany(AppSetting::class, 'group', 'key')
            ->orderBy('sort_order');
    }

    public static function getAllWithSettings(): array
    {
        return self::with('settings')
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(function ($section) {
                return [
                    $section->key => [
                        'title' => $section->title,
                        'description' => $section->description,
                        'icon' => $section->icon,
                        'columns' => $section->columns,
                        'is_custom' => $section->is_custom,
                        'fields' => $section->settings->map(function ($setting) {
                            $meta = $setting->meta ?? [];

                            unset(
                                $meta['key'],
                                $meta['group'],
                                $meta['type'],
                                $meta['value'],
                                $meta['is_translatable'],
                                $meta['is_custom'],
                                $meta['is_protected'],
                                $meta['sort_order']
                            );

                            return array_merge($meta, [
                                'key' => $setting->key,
                                'group' => $setting->group,
                                'type' => $setting->type,
                                'is_translatable' => $setting->is_translatable,
                            ]);
                        })->toArray(),
                    ],
                ];
            })
            ->toArray();
    }

    public static function seedDefaults(): void
    {
        $defaults = config('filament-app-settings.default_sections', []);

        foreach ($defaults as $key => $section) {
            self::firstOrCreate(
                ['key' => $key],
                [
                    'title' => $section['title'],
                    'description' => $section['description'] ?? null,
                    'icon' => $section['icon'] ?? 'heroicon-o-cog-6-tooth',
                    'columns' => $section['columns'] ?? 2,
                    'is_protected' => $section['is_protected'] ?? true,
                    'sort_order' => $section['sort_order'] ?? 0,
                ]
            );
        }
    }
}
