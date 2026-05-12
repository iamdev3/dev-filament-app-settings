<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingResource\Pages;

use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource;
use DevB\FilamentAppSettings\Resources\AppSettingResource\Schemas\AppSettingForm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateAppSetting extends CreateRecord
{
    protected static string $resource = AppSettingResource::class;

    public function mount(): void
    {
        parent::mount();

        $sourceId = request()->integer('source');

        if (! $sourceId) {
            return;
        }

        $source = AppSetting::find($sourceId);

        if (! $source) {
            return;
        }

        $sourceData = AppSettingForm::prepareDataForForm($source->attributesToArray());

        $this->form->fill([
            ...$sourceData,
            'key' => $this->makeDuplicateKey($source->key),
            'label' => ($sourceData['label'] ?? Str::title(str_replace('_', ' ', $source->key))).' Copy',
            'value' => $source->value,
            'is_custom' => true,
            'is_protected' => false,
            'sort_order' => (AppSetting::where('group', $source->group)->max('sort_order') ?? 0) + 1,
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return AppSettingForm::prepareDataForStorage($data);
    }

    protected function afterCreate(): void
    {
        AppSetting::generateConfig();
    }

    protected function makeDuplicateKey(string $sourceKey): string
    {
        $baseKey = Str::lower($sourceKey.'_copy');
        $candidate = $baseKey;
        $suffix = 1;

        while (AppSetting::where('key', $candidate)->exists()) {
            $candidate = $baseKey.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
