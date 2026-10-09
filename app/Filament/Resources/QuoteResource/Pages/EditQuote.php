<?php

namespace App\Filament\Resources\QuoteResource\Pages;

use App\Filament\Actions\NotifyAction;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\QuoteResource;
use App\Models\Quote;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\Settings;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('send')->label('Send quote')->icon('heroicon-o-paper-airplane')->color('primary')
                ->visible(fn (Quote $record) => in_array($record->status, ['new', 'quoted', 'expired'], true))
                ->requiresConfirmation()->modalDescription('Marks the quote as “Quoted”, sets the validity and notifies the customer by email and a WhatsApp link.')
                ->action(function (Quote $record) {
                    $this->save(false);
                    $record->refresh();
                    if (! $record->quoted_total) {
                        $record->quoted_total = collect($record->quote_lines)->sum(fn ($l) => (float) ($l['total'] ?? 0));
                    }
                    if (! $record->quoted_total) {
                        Notification::make()->title('Add line items or a total first')->danger()->send();

                        return;
                    }
                    $record->fill(['status' => 'quoted', 'valid_until' => $record->valid_until && $record->valid_until->isFuture() ? $record->valid_until : now()->addDays(Settings::int('quote_validity_days', 7))])->save();
                    $link = app(NotificationService::class)->toCustomer('quote_ready', $record, [], true);
                    $n = Notification::make()->title('Quote sent')->success()->persistent();
                    if ($link) {
                        $n->actions([NotificationAction::make('wa')->label('Open WhatsApp')->url($link, true)->button()]);
                    }
                    $n->send();
                    $this->refreshFormData(['status', 'valid_until', 'quoted_total']);
                }),
            Actions\Action::make('convert')->label('Convert to order')->icon('heroicon-o-arrow-right-circle')->color('success')
                ->visible(fn (Quote $record) => ! $record->order_id && $record->quoted_total > 0)
                ->form([
                    Forms\Components\Textarea::make('address')->label('Delivery address')->required()->minLength(10),
                    Forms\Components\Select::make('city')->options(fn () => \App\Models\DeliveryRate::active()->pluck('city', 'city'))->required(),
                    Forms\Components\Select::make('method')->label('Advance by')->options(\App\Enums\PaymentMethod::options())->default('bank')->required(),
                ])
                ->action(function (array $data, Quote $record) {
                    $this->save(false);
                    $order = app(OrderService::class)->fromQuote($record->refresh(), $data['address'], $data['city'], $data['method']);
                    Notification::make()->title('Order '.$order->number.' created')->success()->send();
                    $this->redirect(OrderResource::getUrl('edit', ['record' => $order]));
                }),
            NotifyAction::make(),
            Actions\Action::make('pdf')->label('PDF')->icon('heroicon-o-document-arrow-down')->color('gray')->url(fn (Quote $record) => route('quote.pdf', $record->token), true),
            Actions\Action::make('public')->label('Customer page')->icon('heroicon-o-eye')->color('gray')->url(fn (Quote $record) => $record->url(), true),
            Actions\Action::make('lost')->label('Mark lost')->icon('heroicon-o-x-circle')->color('danger')
                ->visible(fn (Quote $record) => ! in_array($record->status, ['accepted', 'lost'], true))
                ->requiresConfirmation()->action(fn (Quote $record) => $record->update(['status' => 'lost']) && $this->refreshFormData(['status'])),
            Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isOwner()),
        ];
    }
}
