<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExpenseResource extends Resource
{
    use RoleGated;

    protected static string $area = 'finance';

    protected static ?string $model = Expense::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('spent_on')->required()->default(now()),
            Forms\Components\Select::make('category')->options(Expense::CATEGORIES)->required(),
            Forms\Components\TextInput::make('amount')->numeric()->prefix('Rs')->required(),
            Forms\Components\Select::make('order_id')->label('Related order (optional)')->relationship('order', 'number')->searchable()->preload(),
            Forms\Components\TextInput::make('description')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('spent_on', 'desc')->columns([
            Tables\Columns\TextColumn::make('spent_on')->date('j M Y')->sortable(),
            Tables\Columns\TextColumn::make('category')->badge()->formatStateUsing(fn ($state) => Expense::CATEGORIES[$state] ?? $state),
            Tables\Columns\TextColumn::make('description')->searchable(),
            Tables\Columns\TextColumn::make('amount')->money('PKR')->summarize(Tables\Columns\Summarizers\Sum::make()->money('PKR')),
        ])->filters([Tables\Filters\SelectFilter::make('category')->options(Expense::CATEGORIES)])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageExpenses::route('/')];
    }
}
