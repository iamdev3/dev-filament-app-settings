<?php

namespace DevB\FilamentAppSettings\Pages;

use DevB\FilamentAppSettings\AppSettingsPlugin;
use DevB\FilamentAppSettings\Helpers\FormFieldBuilder;
use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Models\AppSettingSection;
use DevB\FilamentAppSettings\Resources\AppSettingResource;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;

class AppSettings extends Page
{
    protected string $view = 'filament-app-settings::pages.app-settings';

    protected static ?string $navigationLabel = 'App Settings';

    protected ?string $subheading = 'Manage all app related settings here';

    public ?array $data = [];

    public static function getNavigationIcon(): string|\BackedEnum|null
    {
        return app(AppSettingsPlugin::class)->getNavigationIcon();
    }

    public static function getNavigationGroup(): ?string
    {
        return app(AppSettingsPlugin::class)->getNavigationGroup();
    }

    public function mount(): void
    {
        AppSettingSection::seedDefaults();
        AppSetting::seedDefaults();

        $settings = AppSetting::all()->mapWithKeys(function ($setting) {
            return [$setting->key => $setting->getFormValue()];
        })->toArray();

        $this->form->fill($settings);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manage_fields')
                ->label('Manage Fields')
                ->icon('heroicon-o-list-bullet')
                ->color('gray')
                ->url(AppSettingResource::getUrl()),

            Action::make('manage_sections')
                ->label('Manage Sections')
                ->icon('heroicon-o-squares-2x2')
                ->color('info')
                ->url(AppSettingSectionResource::getUrl()),

            Action::make('add_setting_field')
                ->label('Add Setting Field')
                ->icon('heroicon-o-plus-circle')
                ->modalWidth('3xl')
                ->form(FormFieldBuilder::getAddFieldSchema())
                ->action(function (array $data, Action $action) {
                    if ($data['field_addition_type'] === 'new_section') {
                        AppSettingSection::create([
                            'key' => $data['new_group'],
                            'title' => $data['new_group_title'],
                            'description' => $data['new_group_description'] ?? null,
                            'icon' => $data['new_group_icon'] ?? 'heroicon-o-cog-6-tooth',
                            'is_custom' => true,
                            'sort_order' => AppSettingSection::max('sort_order') + 1,
                        ]);

                        $group = $data['new_group'];
                    } else {
                        $group = $data['group'];
                    }

                    // Normalise options string to array
                    if (isset($data['options']) && is_string($data['options'])) {
                        $options = [];
                        foreach (explode("\n", $data['options']) as $line) {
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
                        $data['options'] = $options;
                    }

                    $isTranslatable = AppSetting::isTranslatableType($data['type'] ?? null);

                    AppSetting::create([
                        'key' => $data['key'],
                        'value' => AppSetting::prepareValueForStorage($data['default'] ?? null, $isTranslatable),
                        'group' => $group,
                        'type' => $data['type'],
                        'meta' => array_diff_key($data, array_flip([
                            'field_addition_type', 'group', 'new_group', 'new_group_title',
                            'new_group_description', 'new_group_icon', 'key', 'type',
                            'value', 'is_translatable', 'is_custom', 'is_protected', 'sort_order',
                        ])),
                        'is_translatable' => $isTranslatable,
                        'is_custom' => true,
                        'sort_order' => AppSetting::where('group', $group)->max('sort_order') + 1,
                    ]);

                    AppSetting::generateConfig();

                    Notification::make()
                        ->success()
                        ->title('Field Added')
                        ->body('Refreshing the page to show the new field.')
                        ->send();

                    $action->success();
                    $this->js('window.location.reload()');
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    FormFieldBuilder::buildTabsFromDatabase(),
                ])
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save Settings')
                                ->icon('heroicon-o-check')
                                ->action(fn () => $this->save()),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            $setting = AppSetting::where('key', $key)->first();

            if ($setting) {
                $setting->update([
                    'value' => AppSetting::prepareValueForStorage($value, $setting->supportsTranslatableValue()),
                ]);
            }
        }

        AppSetting::generateConfig();

        Notification::make()
            ->success()
            ->title('Settings Saved')
            ->send();
    }
}
