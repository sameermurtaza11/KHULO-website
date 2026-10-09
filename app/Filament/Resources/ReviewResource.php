<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    use RoleGated;

    protected static string $area = 'sales';

    protected static ?string $model = Review::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 5;


    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->disabled(),
            Forms\Components\TextInput::make('rating')->disabled(),
            Forms\Components\TextInput::make('title'),
            Forms\Components\Textarea::make('body')->rows(4)->columnSpanFull(),
            Forms\Components\Select::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved (public)', 'rejected' => 'Rejected'])->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('order.number')->label('Order'),
            Tables\Columns\TextColumn::make('name'),
            Tables\Columns\TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', $state)),
            Tables\Columns\TextColumn::make('body')->limit(60),
            Tables\Columns\TextColumn::make('status')->badge()->color(fn ($state) => ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$state] ?? 'gray'),
        ])->actions([
            Tables\Actions\Action::make('approve')->label('Approve')->icon('heroicon-o-check')->visible(fn (Review $record) => $record->status !== 'approved')->action(fn (Review $record) => $record->update(['status' => 'approved'])),
            Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReviews::route('/')];
    }
}
