<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Security extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.security';

    protected static ?string $title = 'My security (2FA)';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recovery')->label('Generate new recovery codes')->icon('heroicon-o-key')->color('gray')
                ->visible(fn () => auth()->user()->hasTwoFactor())
                ->form([Forms\Components\TextInput::make('password')->password()->required()->label('Confirm your password')])
                ->action(function (array $data) {
                    $user = auth()->user();
                    if (! Hash::check($data['password'], $user->password)) {
                        Notification::make()->title('Wrong password')->danger()->send();

                        return;
                    }
                    $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
                    $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes)])->save();
                    Notification::make()->title('New recovery codes — save them now')->body(implode('   ', $codes))->persistent()->success()->send();
                }),
        ];
    }
}
