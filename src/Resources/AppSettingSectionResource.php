<?php

namespace DevB\FilamentAppSettings\Resources;

use DevB\FilamentAppSettings\AppSettingsPlugin;
use DevB\FilamentAppSettings\Models\AppSettingSection;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Pages\CreateAppSettingSection;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Pages\EditAppSettingSection;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Pages\ListAppSettingSections;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Schemas\AppSettingSectionForm;
use DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Tables\AppSettingSectionsTable;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AppSettingSectionResource extends Resource
{
    protected static ?string $model = AppSettingSection::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return app(AppSettingsPlugin::class)->getNavigationGroup();
    }

    public static function form(Schema $schema): Schema
    {
        return AppSettingSectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AppSettingSectionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppSettingSections::route('/'),
            'create' => CreateAppSettingSection::route('/create'),
            'edit' => EditAppSettingSection::route('/{record}/edit'),
        ];
    }
}
