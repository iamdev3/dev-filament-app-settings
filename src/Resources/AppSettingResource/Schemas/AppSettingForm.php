<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingResource\Schemas;

use DevB\FilamentAppSettings\Models\AppSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppSettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Field Identity')
                ->description('Define the section, type, key, and core behavior for this setting field.')
                ->icon('heroicon-o-adjustments-horizontal')
                ->iconColor('primary')
                ->schema([
                    Select::make('group')
                        ->label('Section')
                        ->options(AppSetting::getAvailableSections())
                        ->placeholder('Choose a section')
                        ->required()->searchable()->columnSpan(2),

                    Select::make('type')
                        ->label('Field Type')
                        ->options(self::getTypeOptions())
                        ->placeholder('Choose a field type')
                        ->required()->searchable()->live()->columnSpan(2),

                    TextInput::make('key')
                        ->label('Field Key')
                        ->helperText('Lowercase with underscores only.')
                        ->placeholder('custom_footer_text')
                        ->required()
                        ->regex('/^[A-Za-z_]+$/')
                        ->unique('dev_settings', 'key', ignoreRecord: true)
                        ->disabled(fn ($record) => $record?->is_protected)
                        ->columnSpan(2),

                    TextInput::make('label')
                        ->label('Field Label')
                        ->placeholder('Footer Text')
                        ->required()->columnSpan(2),

                    TextInput::make('sort_order')
                        ->label('Sort Order')->numeric()->required()->default(0)
                        ->helperText('Lower numbers appear earlier inside the section.')
                        ->columnSpan(2),

                    Group::make()->schema([
                        Toggle::make('required')->label('Required')->default(false),
                        Toggle::make('columnSpanFull')->label('Full Width')->default(false),

                        Toggle::make('is_custom')
                            ->label('Custom Field')
                            ->helperText(fn ($record) => $record
                                ? 'Managed by the system.'
                                : 'New fields created here are marked as custom automatically.')
                            ->default(true)->disabled()->dehydrated(),

                        Toggle::make('is_protected')
                            ->label('Protected')
                            ->helperText(fn ($record) => $record
                                ? 'System-controlled. Protected fields cannot be structurally edited.'
                                : 'New fields created here are not protected by default.')
                            ->default(false)->disabled()->dehydrated(),

                        Toggle::make('advanced_meta_mode')
                            ->label('Advanced Meta JSON')
                            ->helperText('Switch to raw meta editing only when you need full control.')
                            ->default(false)->live(),
                    ])->columns(3)->columnSpanFull(),
                ])
                ->columns(4)->columnSpanFull(),

            Section::make('Value')
                ->description('Set the current saved value and the default value used by the renderer.')
                ->icon('heroicon-o-pencil-square')->iconColor('primary')
                ->schema([
                    Textarea::make('value')
                        ->label('Current Value')
                        ->helperText('Leave empty if this field has no saved value yet.')
                        ->rows(3)->columnSpanFull(),

                    Textarea::make('default')
                        ->label('Default Value')
                        ->helperText('Used when this field is first created.')
                        ->rows(3)->columnSpanFull()
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => ! in_array($get('type'), ['toggle', 'select', 'multi-select', 'radio'], true)),

                    Select::make('default_toggle')
                        ->label('Default State')
                        ->options(['0' => 'Off', '1' => 'On'])
                        ->default('0')
                        ->placeholder('Choose the default state')
                        ->columnSpanFull()
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => $get('type') === 'toggle'),

                    TextInput::make('default_option')
                        ->label('Default Option Key')
                        ->helperText('Use one of the option keys configured below.')
                        ->placeholder('published')
                        ->columnSpanFull()
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => in_array($get('type'), ['select', 'multi-select', 'radio'], true)),
                ])
                ->columns(2),

            Section::make('Display Options')
                ->description('Control helper copy and presentation details.')
                ->icon('heroicon-o-eye')->iconColor('primary')
                ->schema([
                    TextInput::make('placeholder')
                        ->label('Placeholder')
                        ->placeholder('Enter a helpful prompt')
                        ->columnSpanFull()
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => in_array($get('type'), ['text', 'email', 'password', 'number', 'textarea', 'select', 'multi-select', 'image'], true)),

                    Textarea::make('helper_text')
                        ->label('Helper Text')->rows(2)->columnSpanFull()
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode')),

                    Select::make('rows')
                        ->label('Textarea Rows')
                        ->options([2 => '2 rows', 3 => '3 rows', 4 => '4 rows', 5 => '5 rows', 6 => '6 rows'])
                        ->default(3)->placeholder('Choose rows')
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => $get('type') === 'textarea'),

                    Select::make('searchable')
                        ->label('Searchable Options')
                        ->options([false => 'No', true => 'Yes'])
                        ->default(false)->placeholder('Choose option search behavior')
                        ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                        ->visible(fn ($get) => in_array($get('type'), ['select', 'multi-select'], true)),
                ])
                ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                ->columns(2),

            Section::make('Selectable Options')
                ->description('Only used for select, multi-select, and radio fields. One option per line using key|Label.')
                ->icon('heroicon-o-list-bullet')->iconColor('primary')
                ->schema([
                    Textarea::make('options_text')
                        ->label('Options')
                        ->placeholder("draft|Draft\npublished|Published")
                        ->rows(8)
                        ->helperText('Each line can be `key|Label` or just `Label`.')
                        ->columnSpanFull()
                        ->required(fn ($get) => in_array($get('type'), ['select', 'multi-select', 'radio'], true)),
                ])
                ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                ->visible(fn ($get) => ! (bool) $get('advanced_meta_mode') && in_array($get('type'), ['select', 'multi-select', 'radio'], true)),

            Section::make('Number Rules')
                ->description('Limit numeric values.')
                ->icon('heroicon-o-calculator')->iconColor('primary')
                ->schema([
                    TextInput::make('min')->label('Minimum')->numeric(),
                    TextInput::make('max')->label('Maximum')->numeric(),
                    Select::make('step')
                        ->label('Step')
                        ->options(['1' => '1', '0.1' => '0.1', '0.01' => '0.01', '5' => '5', '10' => '10'])
                        ->default('1')->placeholder('Choose a step'),
                ])
                ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                ->columns(3)
                ->visible(fn ($get) => ! (bool) $get('advanced_meta_mode') && $get('type') === 'number'),

            Section::make('Image Upload')
                ->description('Control image storage settings.')
                ->icon('heroicon-o-photo')->iconColor('primary')
                ->schema([
                    Select::make('disk')
                        ->label('Storage Disk')
                        ->options(['public' => 'public'])
                        ->default('public')->placeholder('Choose a disk'),
                    Select::make('directory')
                        ->label('Upload Directory')
                        ->options(['settings' => 'settings', 'images' => 'images'])
                        ->default('settings')->placeholder('Choose a directory'),
                    Select::make('maxSize')
                        ->label('Max Size')
                        ->options([512 => '512 KB', 1024 => '1 MB', 2048 => '2 MB', 4096 => '4 MB'])
                        ->default(2048)->placeholder('Choose file size'),
                ])
                ->hidden(fn ($get) => (bool) $get('advanced_meta_mode'))
                ->columns(3)
                ->visible(fn ($get) => ! (bool) $get('advanced_meta_mode') && $get('type') === 'image'),

            Section::make('Meta JSON')
                ->description('Directly edit the meta configuration payload used to render this field.')
                ->icon('heroicon-o-code-bracket')->iconColor('warning')
                ->schema([
                    Textarea::make('raw_meta_json')
                        ->label('Meta JSON')->rows(16)->columnSpanFull()
                        ->rule('json')
                        ->helperText('Valid JSON only. Key, section, type, and flags are still controlled by the main form.'),
                ])
                ->visible(fn ($get) => (bool) $get('advanced_meta_mode')),
        ]);
    }

    // ── Data transformers (used by Create/Edit pages) ─────────────────────

    public static function prepareDataForForm(array $data): array
    {
        $meta = self::stripReservedMetaKeys(is_array($data['meta'] ?? null) ? $data['meta'] : []);
        $default = $meta['default'] ?? null;
        $type = $data['type'] ?? $meta['type'] ?? 'text';

        return array_merge($data, $meta, [
            'label' => $meta['label'] ?? str($data['key'] ?? '')->replace('_', ' ')->title()->value(),
            'default' => in_array($type, ['toggle', 'select', 'multi-select', 'radio'], true) ? null : $default,
            'default_toggle' => $type === 'toggle' ? (string) ($default ?? '0') : '0',
            'default_option' => in_array($type, ['select', 'multi-select', 'radio'], true) ? $default : null,
            'options_text' => self::formatOptionsForTextarea($meta['options'] ?? []),
            'searchable' => (bool) ($meta['searchable'] ?? false),
            'rows' => $meta['rows'] ?? 3,
            'step' => isset($meta['step']) ? (string) $meta['step'] : '1',
            'disk' => $meta['disk'] ?? 'public',
            'directory' => $meta['directory'] ?? 'settings',
            'maxSize' => $meta['maxSize'] ?? 2048,
            'advanced_meta_mode' => false,
            'raw_meta_json' => self::formatMetaForJsonEditor($meta),
        ]);
    }

    public static function prepareDataForStorage(array $data, ?AppSetting $record = null): array
    {
        $isTranslatable = AppSetting::isTranslatableType($data['type'] ?? null);

        $defaultValue = match ($data['type']) {
            'toggle' => $data['default_toggle'] ?? '0',
            'select', 'multi-select', 'radio' => $data['default_option'] ?? null,
            default => $data['default'] ?? null,
        };

        $meta = (bool) ($data['advanced_meta_mode'] ?? false)
            ? self::prepareRawMeta($data)
            : self::prepareStructuredMeta($data, $defaultValue, is_array($record?->meta ?? null) ? $record->meta : []);

        return [
            'key' => $data['key'],
            'value' => AppSetting::prepareValueForStorage($data['value'] ?? $defaultValue, $isTranslatable),
            'group' => $data['group'],
            'type' => $data['type'],
            'meta' => $meta,
            'is_translatable' => $isTranslatable,
            'is_custom' => $record?->is_custom ?? true,
            'is_protected' => $record?->is_protected ?? false,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    public static function getTypeOptions(): array
    {
        return [
            'text' => 'Text Input',
            'multilang_text_input' => 'Multi Language Text Input',
            'email' => 'Email',
            'password' => 'Password',
            'number' => 'Number',
            'textarea' => 'Textarea',
            'multilang_textarea' => 'Multi Language Textarea',
            'richtext' => 'Rich Text Editor',
            'color' => 'Color Picker',
            'select' => 'Select Dropdown',
            'multi-select' => 'Multi Select',
            'toggle' => 'Toggle Switch',
            'radio' => 'Radio Buttons',
            'image' => 'Image Upload',
        ];
    }

    // ── Internal helpers ──────────────────────────────────────────────────

    protected static function prepareStructuredMeta(array $data, mixed $defaultValue, array $existingMeta = []): array
    {
        $meta = self::stripReservedMetaKeys($existingMeta);

        $structured = [
            'label' => $data['label'],
            'placeholder' => $data['placeholder'] ?? null,
            'required' => (bool) ($data['required'] ?? false),
            'columnSpanFull' => (bool) ($data['columnSpanFull'] ?? false),
            'helper_text' => $data['helper_text'] ?? null,
            'searchable' => filter_var($data['searchable'] ?? false, FILTER_VALIDATE_BOOL),
            'rows' => $data['type'] === 'textarea' ? (int) ($data['rows'] ?? 3) : null,
            'options' => in_array($data['type'], ['select', 'multi-select', 'radio'], true)
                ? self::parseOptionsTextarea($data['options_text'] ?? null)
                : null,
            'default' => $defaultValue,
            'min' => $data['type'] === 'number' && filled($data['min'] ?? null) ? (float) $data['min'] : null,
            'max' => $data['type'] === 'number' && filled($data['max'] ?? null) ? (float) $data['max'] : null,
            'step' => $data['type'] === 'number' ? (float) ($data['step'] ?? 1) : null,
            'disk' => $data['type'] === 'image' ? ($data['disk'] ?? 'public') : null,
            'directory' => $data['type'] === 'image' ? ($data['directory'] ?? 'settings') : null,
            'maxSize' => $data['type'] === 'image' ? (int) ($data['maxSize'] ?? 2048) : null,
        ];

        foreach ($structured as $k => $v) {
            if ($v === null || $v === []) {
                unset($meta[$k]);
            } else {
                $meta[$k] = $v;
            }
        }

        return $meta;
    }

    protected static function prepareRawMeta(array $data): array
    {
        $meta = json_decode($data['raw_meta_json'] ?? '{}', true);
        if (! is_array($meta)) {
            $meta = [];
        }
        $meta['label'] = $data['label'];
        $meta['required'] = (bool) ($data['required'] ?? false);
        $meta['columnSpanFull'] = (bool) ($data['columnSpanFull'] ?? false);

        return self::stripReservedMetaKeys($meta);
    }

    protected static function stripReservedMetaKeys(array $meta): array
    {
        unset(
            $meta['key'], $meta['group'], $meta['type'], $meta['value'],
            $meta['is_translatable'], $meta['is_custom'], $meta['is_protected'], $meta['sort_order']
        );

        return $meta;
    }

    protected static function parseOptionsTextarea(?string $text): array
    {
        if (blank($text)) {
            return [];
        }

        $options = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_contains($line, '|')) {
                [$k, $v] = explode('|', $line, 2);
                $options[trim($k)] = trim($v);
            } else {
                $options[$line] = $line;
            }
        }

        return $options;
    }

    protected static function formatOptionsForTextarea(array $options): ?string
    {
        if ($options === []) {
            return null;
        }

        return collect($options)
            ->map(fn ($label, $key) => $key.'|'.$label)
            ->implode(PHP_EOL);
    }

    protected static function formatMetaForJsonEditor(array $meta): string
    {
        return json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}';
    }
}
