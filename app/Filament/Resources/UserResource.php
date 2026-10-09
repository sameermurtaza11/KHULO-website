<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    use RoleGated;

    protected static string $area = 'users';

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Team & roles';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('phone')->tel(),
            Forms\Components\Select::make('role')->options(User::ROLES)->required()->default('ops')->helperText('Owner: everything · Operations: orders, quotes, catalog, suppliers · Sales: quotes, customers, read-only orders.'),
            Forms\Components\TextInput::make('password')->password()->revealable()->required(fn (?User $record) => ! $record)->minLength(10)
                ->dehydrated(fn ($state) => filled($state))->dehydrateStateUsing(fn ($state) => $state)->helperText('At least 10 characters. Leave blank to keep the current password.'),
            Forms\Components\Toggle::make('is_active')->default(true)->label('Can sign in'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('email')->searchable(),
            Tables\Columns\TextColumn::make('role')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state),
            Tables\Columns\IconColumn::make('two_factor')->label('2FA')->boolean()->state(fn (User $record) => $record->hasTwoFactor()),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->actions([
            Tables\Actions\Action::make('reset2fa')->label('Reset 2FA')->icon('heroicon-o-key')->color('warning')->requiresConfirmation()
                ->modalDescription('The user will have to set up their authenticator again at next sign-in.')
                ->visible(fn (User $record) => $record->hasTwoFactor())
                ->action(fn (User $record) => $record->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save()),
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make()->visible(fn (User $record) => $record->id !== auth()->id()),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
