<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    use RoleGated;

    protected static string $area = 'users';

    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('created_at')->dateTime('j M Y, g:i:s a')->sortable(),
            Tables\Columns\TextColumn::make('user.name')->default('System / customer')->label('Who'),
            Tables\Columns\TextColumn::make('event')->badge()->color(fn ($state) => ['created' => 'success', 'updated' => 'warning', 'deleted' => 'danger'][$state] ?? 'gray'),
            Tables\Columns\TextColumn::make('auditable_type')->label('Record')->formatStateUsing(fn ($state, AuditLog $record) => class_basename($state).' #'.$record->auditable_id),
            Tables\Columns\TextColumn::make('changes')->label('Changes')->state(fn (AuditLog $record) => collect($record->new_values ?? [])->map(fn ($v, $k) => $k.': '.(isset($record->old_values[$k]) ? json_encode($record->old_values[$k]).' → ' : '').json_encode($v))->take(3)->implode(' | '))->limit(90)->wrap(),
            Tables\Columns\TextColumn::make('ip')->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            Tables\Filters\SelectFilter::make('event')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
            Tables\Filters\SelectFilter::make('auditable_type')->label('Record type')->options(fn () => AuditLog::distinct()->pluck('auditable_type')->mapWithKeys(fn ($t) => [$t => class_basename($t)])->all()),
            Tables\Filters\SelectFilter::make('user_id')->label('User')->relationship('user', 'name'),
        ])->actions([Tables\Actions\ViewAction::make()]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('created_at')->dateTime(),
            Infolists\Components\TextEntry::make('user.name')->label('Who')->default('System / customer'),
            Infolists\Components\TextEntry::make('event'),
            Infolists\Components\TextEntry::make('auditable_type'),
            Infolists\Components\TextEntry::make('old_values')->label('Before')->state(fn (AuditLog $record) => json_encode($record->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-wrap font-mono text-xs']),
            Infolists\Components\TextEntry::make('new_values')->label('After')->state(fn (AuditLog $record) => json_encode($record->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-wrap font-mono text-xs']),
        ])->columns(2);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/')];
    }
}
