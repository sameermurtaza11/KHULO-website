<?php

namespace App\Filament\Actions;

use App\Models\MessageTemplate;
use App\Models\Order;
use App\Models\Quote;
use App\Services\NotificationService;
use Filament\Forms\Components\Select;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;

/** "Send message" — emails the customer with a template and hands the admin a one-click WhatsApp link. */
class NotifyAction
{
    public static function make(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('notify')
            ->label('Send message')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('gray')
            ->form([
                Select::make('template')->label('Template')->options(fn () => MessageTemplate::where('is_active', true)->pluck('name', 'key'))->required()->searchable(),
            ])
            ->action(function (array $data, Order|Quote $record) {
                $link = app(NotificationService::class)->toCustomer($data['template'], $record, [], true);
                $n = Notification::make()->title('Message sent')->body($record->email ? 'Email queued for '.$record->email.'.' : 'No email on file — use WhatsApp.')->success();
                if ($link) {
                    $n->actions([NotificationAction::make('wa')->label('Open WhatsApp')->url($link, true)->button()]);
                }
                $n->persistent()->send();
            });
    }
}
