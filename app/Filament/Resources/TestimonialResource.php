<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    use RoleGated;

    protected static string $area = 'content';

    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('business'),
            Forms\Components\Textarea::make('quote')->required()->rows(4)->columnSpanFull(),
            Forms\Components\Select::make('rating')->options([5 => '5', 4 => '4', 3 => '3'])->default(5),
            Forms\Components\Toggle::make('has_permission')->label('We have the customer’s permission to publish')->required(),
            Forms\Components\Toggle::make('is_active')->label('Show on site')->helperText('Only shown when permission is ticked too. Real testimonials only.'),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('business'),
            Tables\Columns\TextColumn::make('quote')->limit(60),
            Tables\Columns\IconColumn::make('has_permission')->boolean()->label('Permission'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Live'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTestimonials::route('/')];
    }
}
