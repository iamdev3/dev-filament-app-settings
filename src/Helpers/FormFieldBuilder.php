<?php

namespace DevB\FilamentAppSettings\Helpers;

use Closure;
use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Models\AppSettingSection;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class FormFieldBuilder
{
    protected static ?array $cachedLocales = null;

    protected static ?array $cachedLocaleDirections = null;

    /**
     * Injected by AppSettingsPlugin::boot().
     * Should return a Collection (objects with code/name/direction) or array ['code' => 'Label'].
     */
    protected static ?Closure $localeResolver = null;

    public static function setLocaleResolver(?Closure $resolver): void
    {
        static::$localeResolver = $resolver;
        static::$cachedLocales = null;
        static::$cachedLocaleDirections = null;
    }

    // ── Tab builder ───────────────────────────────────────────────────────

    public static function buildTabsFromDatabase(): Tabs
    {
        $sections = AppSettingSection::getAllWithSettings();
        $allTabs = [];

        foreach ($sections as $sectionData) {
            $sectionFields = [];

            foreach ($sectionData['fields'] as $fieldConfig) {
                $sectionFields[] = self::renderField($fieldConfig);
            }

            $sectionComponent = Section::make()
                ->heading($sectionData['title'])
                ->description($sectionData['description'] ?? '')
                ->icon($sectionData['icon'] ?? 'heroicon-o-cog-6-tooth')
                ->iconColor('primary')
                ->columns(['sm' => 1, 'md' => $sectionData['columns'] ?? 2])
                ->columnSpanFull()
                ->schema($sectionFields);

            $allTabs[] = Tab::make($sectionData['title'])
                ->icon($sectionData['icon'] ?? 'heroicon-o-cog-6-tooth')
                ->schema([$sectionComponent]);
        }

        return Tabs::make('Settings Tabs')
            ->tabs($allTabs)
            ->extraAttributes(['class' => 'settings-tabs-responsive'])
            ->vertical(fn () => ! str_contains(strtolower(request()->userAgent() ?? ''), 'mobile'))
            ->contained();
    }

    // ── Field renderer ────────────────────────────────────────────────────

    public static function renderField(array $fieldDefinition)
    {
        if (in_array($fieldDefinition['type'], ['multilang_text_input', 'multilang_textarea'], true)) {
            return match ($fieldDefinition['type']) {
                'multilang_text_input' => self::makeTranslatableTextInput($fieldDefinition),
                'multilang_textarea' => self::makeTranslatableTextarea($fieldDefinition),
            };
        }

        return match ($fieldDefinition['type']) {
            'text' => self::configureTextInput(
                TextInput::make($fieldDefinition['key']),
                $fieldDefinition
            ),

            'email' => self::configureTextInput(
                TextInput::make($fieldDefinition['key'])->email(),
                $fieldDefinition
            ),

            'password' => self::configureTextInput(
                TextInput::make($fieldDefinition['key'])->password(),
                $fieldDefinition,
                applyDefault: false
            ),

            'number' => TextInput::make($fieldDefinition['key'])
                ->numeric()
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->placeholder($fieldDefinition['placeholder'] ?? null)
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->minValue($fieldDefinition['min'] ?? null)
                ->maxValue($fieldDefinition['max'] ?? null)
                ->step($fieldDefinition['step'] ?? null)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'textarea' => self::configureTextarea(
                Textarea::make($fieldDefinition['key']),
                $fieldDefinition
            ),

            'richtext' => RichEditor::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'color' => ColorPicker::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'select' => Select::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->options($fieldDefinition['options'] ?? [])
                ->searchable($fieldDefinition['searchable'] ?? false)
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->placeholder($fieldDefinition['placeholder'] ?? 'Select an option')
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'multi-select' => Select::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->options($fieldDefinition['options'] ?? [])
                ->searchable($fieldDefinition['searchable'] ?? false)
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->multiple(true)
                ->placeholder($fieldDefinition['placeholder'] ?? 'Select options')
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->dehydrateStateUsing(fn ($state) => json_encode($state))
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'toggle' => Toggle::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? false)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'radio' => Radio::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->options($fieldDefinition['options'] ?? [])
                ->required($fieldDefinition['required'] ?? false)
                ->default($fieldDefinition['default'] ?? null)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            'image' => FileUpload::make($fieldDefinition['key'])
                ->label($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
                ->placeholder($fieldDefinition['placeholder'] ?? null)
                ->required($fieldDefinition['required'] ?? false)
                ->disk($fieldDefinition['disk'] ?? 'public')
                ->directory($fieldDefinition['directory'] ?? 'images')
                ->image()
                ->maxSize($fieldDefinition['maxSize'] ?? 2048)
                ->default($fieldDefinition['default'] ?? null)
                ->imagePreviewHeight('250')
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull())
                ->helperText($fieldDefinition['helper_text'] ?? null),

            default => TextInput::make($fieldDefinition['key'])
                ->label(self::getFieldLabel($fieldDefinition))
                ->placeholder($fieldDefinition['placeholder'] ?? null)
                ->required($fieldDefinition['required'] ?? false)
                ->when($fieldDefinition['columnSpanFull'] ?? false, fn ($f) => $f->columnSpanFull()),
        };
    }

    // ── Translatable field builders ───────────────────────────────────────

    protected static function makeTranslatableTextInput(array $fieldDefinition): Section
    {
        return self::makeTranslatableFieldSection(
            $fieldDefinition,
            function (string $fieldPath, bool $isRequired, string $locale) use ($fieldDefinition) {
                $field = TextInput::make($fieldPath)
                    ->hiddenLabel()
                    ->required($isRequired)
                    ->extraAttributes(self::getLocaleDirectionAttributes($locale));

                self::applyOptionalMethod($field, $fieldDefinition, 'placeholder', 'placeholder');
                self::applyOptionalMethod($field, $fieldDefinition, 'helper_text', 'helperText');
                self::applyOptionalMethod($field, $fieldDefinition, 'prefix_icon', 'prefixIcon');
                self::applyOptionalMethod($field, $fieldDefinition, 'suffix_icon', 'suffixIcon');
                self::applyOptionalMethod($field, $fieldDefinition, 'regex', 'regex');
                self::applyOptionalMethod($field, $fieldDefinition, 'min_length', 'minLength', true);
                self::applyOptionalMethod($field, $fieldDefinition, 'max_length', 'maxLength', true);

                return $field;
            }
        );
    }

    protected static function makeTranslatableTextarea(array $fieldDefinition): Section
    {
        return self::makeTranslatableFieldSection(
            $fieldDefinition,
            function (string $fieldPath, bool $isRequired, string $locale) use ($fieldDefinition) {
                $field = Textarea::make($fieldPath)
                    ->hiddenLabel()
                    ->required($isRequired)
                    ->rows($fieldDefinition['rows'] ?? 3)
                    ->extraAttributes(self::getLocaleDirectionAttributes($locale));

                self::applyOptionalMethod($field, $fieldDefinition, 'placeholder', 'placeholder');
                self::applyOptionalMethod($field, $fieldDefinition, 'helper_text', 'helperText');
                self::applyOptionalMethod($field, $fieldDefinition, 'min_length', 'minLength', true);
                self::applyOptionalMethod($field, $fieldDefinition, 'max_length', 'maxLength', true);

                return $field;
            }
        );
    }

    protected static function makeTranslatableFieldSection(array $fieldDefinition, callable $fieldFactory): Section
    {
        $locales = self::getEnabledLocales();
        $primaryLocale = self::getPrimaryLocale($locales);
        $tabs = [];

        foreach ($locales as $localeCode => $localeLabel) {
            $tabs[] = Tab::make(strtoupper($localeCode))
                ->label($localeLabel)
                ->schema([
                    $fieldFactory(
                        "{$fieldDefinition['key']}.{$localeCode}",
                        (bool) ($fieldDefinition['required'] ?? false) && $localeCode === $primaryLocale,
                        $localeCode
                    ),
                ]);
        }

        return Section::make($fieldDefinition['label'] ?? ucfirst($fieldDefinition['key']))
            ->description($fieldDefinition['helper_text'] ?? null)
            ->schema([
                Tabs::make("{$fieldDefinition['key']}_translations")
                    ->extraAttributes(['class' => 'settings-translatable-tabs'])
                    ->tabs($tabs)
                    ->columnSpanFull(),
            ])
            ->extraAttributes(['class' => 'settings-translatable-field'])
            ->when(
                $fieldDefinition['columnSpanFull'] ?? false,
                fn (Section $s) => $s->columnSpanFull()
            );
    }

    // ── Locale resolution (abstracted — no Language model dependency) ──────

    protected static function getEnabledLocales(): array
    {
        if (static::$cachedLocales !== null) {
            return static::$cachedLocales;
        }

        if (static::$localeResolver !== null) {
            $resolved = (static::$localeResolver)();

            // Accept Eloquent collection with code/name/direction attributes
            if ($resolved instanceof \Illuminate\Support\Collection && $resolved->isNotEmpty() && is_object($resolved->first())) {
                static::$cachedLocaleDirections = $resolved
                    ->pluck('direction', 'code')
                    ->map(fn ($dir) => $dir ?? 'ltr')
                    ->toArray();
                static::$cachedLocales = $resolved->pluck('name', 'code')->toArray();
            } elseif (is_array($resolved) && $resolved !== []) {
                // Accept plain ['code' => 'Label'] array; directions default to ltr
                static::$cachedLocales = $resolved;
                static::$cachedLocaleDirections = array_fill_keys(array_keys($resolved), 'ltr');
            }
        }

        if (empty(static::$cachedLocales)) {
            $locale = config('app.locale', 'en');
            static::$cachedLocales = [$locale => 'English'];
            static::$cachedLocaleDirections = [$locale => 'ltr'];
        }

        return static::$cachedLocales;
    }

    protected static function getPrimaryLocale(array $locales): string
    {
        $appLocale = config('app.locale', 'en');

        return array_key_exists($appLocale, $locales) ? $appLocale : array_key_first($locales);
    }

    protected static function getLocaleDirectionAttributes(string $locale): array
    {
        if (static::$cachedLocaleDirections === null) {
            self::getEnabledLocales();
        }

        return ['dir' => static::$cachedLocaleDirections[$locale] ?? 'ltr'];
    }

    // ── "Add Field" modal schema ──────────────────────────────────────────

    public static function getAddFieldSchema(): array
    {
        return [
            Section::make('Section Configuration')
                ->schema([
                    Radio::make('field_addition_type')
                        ->label('Add Field To')
                        ->options([
                            'existing_section' => 'Existing Section',
                            'new_section' => 'New Section',
                        ])
                        ->default('existing_section')
                        ->required()
                        ->live()
                        ->columnSpanFull(),

                    Select::make('group')
                        ->label('Select Section')
                        ->options(AppSetting::getAvailableSections())
                        ->required()
                        ->searchable()
                        ->visible(fn ($get) => $get('field_addition_type') === 'existing_section'),

                    TextInput::make('new_group')
                        ->label('Section Key')
                        ->helperText('Lowercase, underscores only (e.g., custom_section)')
                        ->required()
                        ->regex('/^[a-z_]+$/')
                        ->visible(fn ($get) => $get('field_addition_type') === 'new_section'),

                    TextInput::make('new_group_title')
                        ->label('Section Title')
                        ->required()
                        ->visible(fn ($get) => $get('field_addition_type') === 'new_section'),

                    Textarea::make('new_group_description')
                        ->label('Section Description')
                        ->rows(2)
                        ->visible(fn ($get) => $get('field_addition_type') === 'new_section'),

                    TextInput::make('new_group_icon')
                        ->label('Section Icon')
                        ->placeholder('heroicon-o-cog-6-tooth')
                        ->default('heroicon-o-cog-6-tooth')
                        ->visible(fn ($get) => $get('field_addition_type') === 'new_section'),
                ])
                ->columns(2),

            Section::make('Basic Field Configuration')
                ->schema([
                    TextInput::make('key')
                        ->label('Field Key')
                        ->helperText('Lowercase, underscores (e.g., custom_footer_text)')
                        ->required()
                        ->unique('dev_settings', 'key')
                        ->regex('/^[a-z_]+$/')
                        ->live(debounce: 500),

                    TextInput::make('label')
                        ->label('Field Label')
                        ->required(),

                    Select::make('type')
                        ->label('Field Type')
                        ->options([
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
                        ])
                        ->required()
                        ->live()
                        ->searchable()
                        ->columnSpanFull(),

                    Toggle::make('required')
                        ->label('Required Field')
                        ->default(false),

                    Toggle::make('columnSpanFull')
                        ->label('Full Width')
                        ->default(false),
                ])
                ->columns(2),

            Section::make('Text Input Settings')
                ->schema([
                    TextInput::make('placeholder')->label('Placeholder Text'),
                    TextInput::make('prefix_icon')->label('Prefix Icon')->placeholder('heroicon-o-envelope'),
                    TextInput::make('suffix_icon')->label('Suffix Icon')->placeholder('heroicon-o-information-circle'),
                    TextInput::make('default')->label('Default Value'),
                ])
                ->columns(2)
                ->visible(fn ($get) => in_array($get('type'), ['text', 'email', 'password', 'multilang_text_input']))
                ->collapsible(),

            Section::make('Number Input Settings')
                ->schema([
                    TextInput::make('placeholder')->label('Placeholder Text'),
                    TextInput::make('default')->label('Default Value')->numeric(),
                    TextInput::make('min')->label('Minimum Value')->numeric(),
                    TextInput::make('max')->label('Maximum Value')->numeric(),
                    TextInput::make('step')->label('Step')->numeric()->default(1),
                    TextInput::make('prefix_icon')->label('Prefix Icon'),
                ])
                ->columns(3)
                ->visible(fn ($get) => $get('type') === 'number')
                ->collapsible(),

            Section::make('Textarea Settings')
                ->schema([
                    TextInput::make('placeholder')->label('Placeholder Text'),
                    TextInput::make('rows')->label('Number of Rows')->numeric()->default(3)->minValue(2)->maxValue(20),
                    TextInput::make('default')->label('Default Value'),
                ])
                ->columns(3)
                ->visible(fn ($get) => in_array($get('type'), ['textarea', 'multilang_textarea'], true))
                ->collapsible(),

            Section::make('Select Field Settings')
                ->schema([
                    Toggle::make('searchable')->label('Searchable')->default(false),
                    TextInput::make('placeholder')->label('Placeholder Text')->default('Select an option')->columnSpanFull(),
                    Textarea::make('options')
                        ->label('Options')
                        ->helperText('One per line: key|Label  or just  Label')
                        ->placeholder("key1|Label 1\nkey2|Label 2")
                        ->required()
                        ->rows(6)
                        ->columnSpanFull(),
                    TextInput::make('default')->label('Default Selected Key')->columnSpanFull(),
                ])
                ->columns(2)
                ->visible(fn ($get) => in_array($get('type'), ['select', 'multi-select']))
                ->collapsible(),

            Section::make('Radio Button Settings')
                ->schema([
                    Textarea::make('options')
                        ->label('Options')
                        ->helperText('One per line: key|Label  or just  Label')
                        ->required()
                        ->rows(5)
                        ->columnSpanFull(),
                    TextInput::make('default')->label('Default Selected Key'),
                    Toggle::make('inline')->label('Display Inline')->default(false),
                ])
                ->columns(2)
                ->visible(fn ($get) => $get('type') === 'radio')
                ->collapsible(),

            Section::make('Toggle Settings')
                ->schema([
                    Toggle::make('default')->label('Default State')->default(false),
                    TextInput::make('on_icon')->label('ON Icon')->placeholder('heroicon-o-check-circle'),
                    TextInput::make('off_icon')->label('OFF Icon')->placeholder('heroicon-o-x-circle'),
                    TextInput::make('on_color')->label('ON Color')->placeholder('success'),
                    TextInput::make('off_color')->label('OFF Color')->placeholder('gray'),
                ])
                ->columns(2)
                ->visible(fn ($get) => $get('type') === 'toggle')
                ->collapsible(),

            Section::make('Color Picker Settings')
                ->schema([
                    TextInput::make('default')->label('Default Color')->placeholder('#3b82f6'),
                    Toggle::make('format')->label('RGB Format')->default(false),
                ])
                ->columns(2)
                ->visible(fn ($get) => $get('type') === 'color')
                ->collapsible(),

            Section::make('Image Upload Settings')
                ->schema([
                    TextInput::make('disk')->label('Storage Disk')->default('public'),
                    TextInput::make('directory')->label('Upload Directory')->default('images'),
                    TextInput::make('maxSize')->label('Max File Size (KB)')->numeric()->default(2048),
                    Toggle::make('multiple')->label('Allow Multiple Images')->default(false),
                    TextInput::make('imagePreviewHeight')->label('Preview Height (px)')->numeric()->default(250),
                ])
                ->columns(2)
                ->visible(fn ($get) => $get('type') === 'image')
                ->collapsible(),

            Section::make('Additional Configuration')
                ->schema([
                    Textarea::make('helper_text')->label('Helper Text')->rows(2)->columnSpanFull(),
                ])
                ->collapsible()
                ->collapsed(),
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    protected static function configureTextInput(TextInput $field, array $def, bool $applyDefault = true): TextInput
    {
        $field = self::applyBaseFieldConfiguration($field, $def, $applyDefault);
        self::applyOptionalMethod($field, $def, 'placeholder', 'placeholder');
        self::applyOptionalMethod($field, $def, 'prefix_icon', 'prefixIcon');
        self::applyOptionalMethod($field, $def, 'suffix_icon', 'suffixIcon');
        self::applyOptionalMethod($field, $def, 'regex', 'regex');
        self::applyOptionalMethod($field, $def, 'min_length', 'minLength', true);
        self::applyOptionalMethod($field, $def, 'max_length', 'maxLength', true);

        return $field;
    }

    protected static function configureTextarea(Textarea $field, array $def): Textarea
    {
        $field = self::applyBaseFieldConfiguration($field, $def);
        $field->rows($def['rows'] ?? 3);
        self::applyOptionalMethod($field, $def, 'placeholder', 'placeholder');
        self::applyOptionalMethod($field, $def, 'min_length', 'minLength', true);
        self::applyOptionalMethod($field, $def, 'max_length', 'maxLength', true);

        return $field;
    }

    protected static function applyBaseFieldConfiguration(mixed $field, array $def, bool $applyDefault = true): mixed
    {
        $field
            ->label(self::getFieldLabel($def))
            ->required((bool) ($def['required'] ?? false))
            ->helperText($def['helper_text'] ?? null);

        if ($applyDefault) {
            $field->default($def['default'] ?? null);
        }

        if ($def['columnSpanFull'] ?? false) {
            $field->columnSpanFull();
        }

        return $field;
    }

    protected static function applyOptionalMethod(mixed $field, array $def, string $key, string $method, bool $allowZero = false): void
    {
        if (! array_key_exists($key, $def)) {
            return;
        }

        $value = $def[$key];

        if ($value === null) {
            return;
        }

        if (! $allowZero && blank($value)) {
            return;
        }

        $field->{$method}($value);
    }

    protected static function getFieldLabel(array $def): string
    {
        return $def['label'] ?? ucfirst($def['key']);
    }
}
