<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Pages;

use DevB\FilamentAppSettings\Resources\AppSettingSectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppSettingSection extends EditRecord
{
    protected static string $resource = AppSettingSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (): bool => (bool) $this->record?->is_protected),
        ];
    }
}
