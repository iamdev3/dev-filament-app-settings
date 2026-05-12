<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Pages;

use DevB\FilamentAppSettings\Resources\AppSettingSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppSettingSections extends ListRecords
{
    protected static string $resource = AppSettingSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
