<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingResource\Tables;

use DevB\FilamentAppSettings\Models\AppSetting;
use DevB\FilamentAppSettings\Resources\AppSettingResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AppSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable(),
                TextColumn::make('group')->searchable(),
                TextColumn::make('type')->searchable(),
                IconColumn::make('is_translatable')->boolean(),
                IconColumn::make('is_custom')->boolean(),
                IconColumn::make('is_protected')->boolean(),
                TextColumn::make('sort_order')->numeric()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->options(fn (): array => AppSetting::query()
                        ->orderBy('group')->distinct()->pluck('group', 'group')->toArray()),

                SelectFilter::make('type')
                    ->options(fn (): array => AppSetting::query()
                        ->orderBy('type')->distinct()->pluck('type', 'type')->toArray()),

                TernaryFilter::make('is_custom')->label('Custom Field'),
                TernaryFilter::make('is_protected')->label('Protected'),
            ])
            ->recordActions([
                Action::make('duplicate')
                    ->label('')->tooltip('Duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')->size('lg')
                    ->url(fn ($record): string => AppSettingResource::getUrl('create', ['source' => $record->getKey()])),

                EditAction::make()->label('')->tooltip('Edit')->size('lg'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('')->tooltip('Delete')->size('lg'),
                ]),
            ]);
    }
}
