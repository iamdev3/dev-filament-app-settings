<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingResource\Pages;

use DevB\FilamentAppSettings\Resources\AppSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppSettings extends ListRecords
{
    protected static string $resource = AppSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
