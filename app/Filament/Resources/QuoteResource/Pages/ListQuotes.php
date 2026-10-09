<?php

namespace App\Filament\Resources\QuoteResource\Pages;

use App\Filament\Resources\QuoteResource;
use App\Models\Quote;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListQuotes extends ListRecords
{
    protected static string $resource = QuoteResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New quote')];
    }

    public function getTabs(): array
    {
        return [
            'inbox' => Tab::make('Inbox')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['new', 'quoted']))->badge(Quote::where('status', 'new')->count() ?: null),
            'accepted' => Tab::make('Accepted')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'accepted')),
            'lost' => Tab::make('Lost / expired')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['lost', 'expired'])),
            'saved' => Tab::make('Saved from calculator')->modifyQueryUsing(fn (Builder $query) => $query->where('source', 'configurator')),
            'all' => Tab::make('All'),
        ];
    }
}
