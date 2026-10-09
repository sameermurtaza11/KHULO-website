<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    protected static ?string $title = 'Materials / colours';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->placeholder('Kraft brown'),
            Forms\Components\ColorPicker::make('swatch')->default('#C8935A'),
            Forms\Components\TextInput::make('spec')->label('Spec shown to customer')->placeholder('3-ply E-flute, 300 GSM kraft liner')->columnSpanFull(),
            Forms\Components\Toggle::make('is_default')->label('Pre-selected'),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->columns([
            Tables\Columns\ColorColumn::make('swatch'),
            Tables\Columns\TextColumn::make('name')->weight('bold'),
            Tables\Columns\TextColumn::make('spec')->limit(50),
            Tables\Columns\IconColumn::make('is_default')->boolean()->label('Default'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->headerActions([Tables\Actions\CreateAction::make()])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
