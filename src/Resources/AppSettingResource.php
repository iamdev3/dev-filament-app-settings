<?php

namespace DevB\FilamentAppSettings\Resources;

use DevB\FilamentAppSettings\AppSettingsPlugin;
use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Pages\CreateAppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Pages\EditAppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Pages\ListAppSettings;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Schemas\AppSettingForm;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Tables\AppSettingsTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AppSettingResource extends Resource
{
    protected static ?string $model = AppSetting::class;

    protected static ?string $slug = 'app-setting-fields';

    protected static ?string $navigationLabel = 'Setting Fields';

    protected static ?string $modelLabel = 'Setting Field';

    protected static ?string $pluralModelLabel = 'Setting Fields';

    protected static ?string $recordTitleAttribute = 'key';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return app(AppSettingsPlugin::class)->getNavigationGroup();
    }

    public static function form(Schema $schema): Schema
    {
        return AppSettingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AppSettingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppSettings::route('/'),
            'create' => CreateAppSetting::route('/create'),
            'edit' => EditAppSetting::route('/{record}/edit'),
        ];
    }
}
