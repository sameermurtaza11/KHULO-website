<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\MessageTemplateResource\Pages;
use App\Models\MessageTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MessageTemplateResource extends Resource
{
    use RoleGated;

    protected static string $area = 'content';

    protected static ?string $model = MessageTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 6;


    protected static ?string $navigationLabel = 'Message templates';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('key')->required()->unique(ignoreRecord: true)->disabled(fn (?MessageTemplate $record) => (bool) $record)->dehydrated(),
            Forms\Components\TextInput::make('subject')->columnSpanFull(),
            Forms\Components\Textarea::make('email_body')->rows(8)->columnSpanFull(),
            Forms\Components\Textarea::make('whatsapp_body')->label('WhatsApp message')->rows(4)->columnSpanFull(),
            Forms\Components\Placeholder::make('vars')->label('Placeholders you can use')->content('{name} {brand} {phone} · orders: {order_number} {total} {paid} {balance} {advance} {track_url} {proof_url} {payment_url} {invoice_url} {reorder_url} {courier} {tracking_no} {tracking_url} · quotes: {quote_ref} {quote_url} {valid_until} · sample credit: {coupon_code} {coupon_value} {coupon_min}')->columnSpanFull(),
            Forms\Components\Toggle::make('auto_send')->label('Send automatically when the event happens')->default(true),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('key')->badge()->color('gray'),
            Tables\Columns\ToggleColumn::make('auto_send')->label('Auto-send'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMessageTemplates::route('/')];
    }
}
