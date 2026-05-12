<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingResource\Pages;

use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Schemas\AppSettingForm;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAppSetting extends EditRecord
{
    protected static string $resource = AppSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('duplicate')
                ->label('Duplicate')
                ->icon('heroicon-o-document-duplicate')
                ->color('gray')
                ->url(fn (): string => AppSettingResource::getUrl('create', ['source' => $this->record->getKey()])),

            DeleteAction::make()
                ->hidden(fn (): bool => (bool) $this->record?->is_protected)
                ->after(fn () => AppSetting::generateConfig()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return AppSettingForm::prepareDataForForm($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AppSettingForm::prepareDataForStorage($data, $this->record);
    }

    protected function afterSave(): void
    {
        AppSetting::generateConfig();
    }
}
