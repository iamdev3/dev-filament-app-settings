<?php

namespace DevB\FilamentAppSettings\Resources\AppSettingSectionResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AppSettingSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Settings Section Group')
                ->description('Configure setting page section details')
                ->aside()
                ->schema([
                    TextInput::make('key')
                        ->label('Section Key')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->regex('/^[a-z_]+$/')
                        ->helperText('Lowercase with underscores only')
                        ->columnSpan(2)
                        ->disabled(fn ($record) => $record?->is_protected),

                    TextInput::make('title')
                        ->required()
                        ->columnSpan(2)
                        ->maxLength(255)
                        ->disabled(fn ($record) => $record?->is_protected),

                    Textarea::make('description')
                        ->rows(2)
                        ->placeholder('Short description shown on the section header (max 500 characters)')
                        ->columnSpanFull()
                        ->maxLength(500)
                        ->disabled(fn ($record) => $record?->is_protected),

                    Select::make('icon')
                        ->default('o-cog-6-tooth')
                        ->searchable()
                        ->options(
                            collect(Heroicon::cases())
                                ->filter(fn (Heroicon $icon) => str_starts_with($icon->value, 'o-'))
                                ->mapWithKeys(fn (Heroicon $icon) => ['heroicon-'.$icon->value => $icon->value])
                                ->all()
                        )
                        ->columnSpan(2)
                        ->helperText('Select Heroicon for the section')
                        ->disabled(fn ($record) => $record?->is_protected),

                    Select::make('columns')
                        ->label('Number of Columns')
                        ->columnSpan(2)
                        ->options([1 => '1 Column', 2 => '2 Columns', 3 => '3 Columns'])
                        ->default(2)
                        ->disabled(fn ($record) => $record?->is_protected),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->columnSpan(2)
                        ->helperText('Lower numbers appear first')
                        ->disabled(fn ($record) => $record?->is_protected),

                    Group::make()
                        ->schema([
                            Toggle::make('is_custom')->disabled()->dehydrated(),
                            Toggle::make('is_protected')->disabled()->dehydrated(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ])
                ->columns(4)
                ->columnSpanFull(),
        ]);
    }
}
