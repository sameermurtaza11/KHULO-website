<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;

/** Payment ledger: advance / balance / COD collected. Only "verified" rows count towards paid_total. */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payment ledger';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')->options(['advance' => 'Advance', 'balance' => 'Balance', 'cod' => 'COD collected'])->required(),
            Forms\Components\Select::make('method')->options(PaymentMethod::options())->required(),
            Forms\Components\TextInput::make('amount')->numeric()->prefix('Rs')->required(),
            Forms\Components\TextInput::make('txn_id')->label('Transaction ID'),
            Forms\Components\Select::make('status')->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'])->required()->default('verified'),
            Forms\Components\Textarea::make('notes')->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('method')->formatStateUsing(fn ($state) => PaymentMethod::tryFrom($state)?->label() ?? $state),
                Tables\Columns\TextColumn::make('amount')->money('PKR')->weight('bold'),
                Tables\Columns\TextColumn::make('txn_id')->label('Txn ID')->copyable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn ($state) => ['verified' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('screenshot_path')->label('Proof')->formatStateUsing(fn ($state) => $state ? 'View screenshot' : '—')
                    ->url(fn (Payment $record) => $record->screenshot_path ? URL::temporarySignedRoute('payment.file', now()->addMinutes(30), ['payment' => $record->id]) : null, true),
                Tables\Columns\TextColumn::make('paid_at')->dateTime('j M, g:i a')->toggleable(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Record payment')->mutateFormDataUsing(function (array $data) {
                if (($data['status'] ?? '') === 'verified') {
                    $data['paid_at'] = now();
                    $data['verified_by'] = auth()->id();
                }

                return $data;
            })])
            ->actions([
                Tables\Actions\Action::make('verify')->label('Verify')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (Payment $record) => $record->status !== 'verified')
                    ->requiresConfirmation()
                    ->action(fn (Payment $record) => $record->update(['status' => 'verified', 'paid_at' => now(), 'verified_by' => auth()->id()])),
                Tables\Actions\Action::make('reject')->label('Reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Payment $record) => $record->status === 'pending')
                    ->action(fn (Payment $record) => $record->update(['status' => 'rejected'])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isOwner()),
            ]);
    }
}
