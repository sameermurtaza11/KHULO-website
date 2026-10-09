<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\NotificationLog;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class NotificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'notifications';

    protected static ?string $title = 'Messages sent';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('created_at')->dateTime('j M, g:i a'),
            Tables\Columns\TextColumn::make('channel')->badge(),
            Tables\Columns\TextColumn::make('template_key')->label('Template'),
            Tables\Columns\TextColumn::make('recipient'),
            Tables\Columns\TextColumn::make('status')->badge(),
        ])->actions([
            Tables\Actions\Action::make('wa')->label('Open in WhatsApp')->icon('heroicon-o-chat-bubble-left-right')
                ->visible(fn (NotificationLog $record) => $record->channel === 'whatsapp')
                ->url(fn (NotificationLog $record) => 'https://wa.me/92'.ltrim(\App\Models\Customer::normalizePhone($record->recipient), '0').'?text='.rawurlencode($record->body), true),
            Tables\Actions\ViewAction::make()->modalHeading('Message')->infolist([
                \Filament\Infolists\Components\TextEntry::make('subject'),
                \Filament\Infolists\Components\TextEntry::make('body')->columnSpanFull(),
            ]),
        ]);
    }
}
