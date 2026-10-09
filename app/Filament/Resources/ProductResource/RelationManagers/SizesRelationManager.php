<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SizesRelationManager extends RelationManager
{
    protected static string $relationship = 'sizes';

    protected static ?string $title = 'Preset sizes (mm)';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('label')->required()->placeholder('Medium'),
            Forms\Components\TextInput::make('length')->numeric()->required()->suffix('mm'),
            Forms\Components\TextInput::make('width')->numeric()->required()->suffix('mm'),
            Forms\Components\TextInput::make('height')->numeric()->suffix('mm')->helperText('Leave empty for flat items.'),
            Forms\Components\Toggle::make('is_default')->label('Pre-selected (most popular)'),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->columns([
            Tables\Columns\TextColumn::make('label')->weight('bold'),
            Tables\Columns\TextColumn::make('dims')->label('L × W × H')->state(fn ($record) => $record->length.' × '.$record->width.($record->height ? ' × '.$record->height : '')),
            Tables\Columns\IconColumn::make('is_default')->boolean()->label('Default'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->headerActions([Tables\Actions\CreateAction::make()])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
