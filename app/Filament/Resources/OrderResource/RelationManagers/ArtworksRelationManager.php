<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Enums\OrderStatus;
use App\Models\Artwork;
use App\Services\ArtworkService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Customer artwork + proof versions with the approval log. */
class ArtworksRelationManager extends RelationManager
{
    protected static string $relationship = 'artworks';

    protected static ?string $title = 'Artwork & proofs';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('kind')->badge()->color(fn ($state) => $state === 'proof' ? 'primary' : 'gray'),
                Tables\Columns\TextColumn::make('version')->label('v'),
                Tables\Columns\TextColumn::make('original_name')->label('File')->limit(40),
                Tables\Columns\TextColumn::make('size')->formatStateUsing(fn ($state) => number_format($state / 1024).' KB'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn ($state) => ['approved' => 'success', 'changes_requested' => 'danger', 'pending' => 'warning', 'superseded' => 'gray'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('comment')->limit(50)->tooltip(fn ($record) => $record->comment),
                Tables\Columns\TextColumn::make('created_at')->dateTime('j M, g:i a'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('upload_proof')->label('Upload proof for customer')->icon('heroicon-o-arrow-up-tray')
                    ->form([
                        Forms\Components\FileUpload::make('file')->label('Proof (PDF / PNG / JPG)')->storeFiles(false)->required()->maxSize(25 * 1024),
                        Forms\Components\Toggle::make('notify')->label('Notify customer now (status → Proof sent)')->default(true),
                    ])
                    ->action(function (array $data) {
                        $order = $this->getOwnerRecord();
                        $meta = app(ArtworkService::class)->storeArtwork($data['file'], 'proofs/'.$order->number);
                        $version = ($order->artworks()->where('kind', 'proof')->max('version') ?? 0) + 1;
                        $order->artworks()->where('kind', 'proof')->whereIn('status', ['pending', 'changes_requested'])->update(['status' => 'superseded']);
                        $proof = $order->artworks()->create($meta + ['kind' => 'proof', 'version' => $version, 'status' => 'pending', 'user_id' => auth()->id(), 'customer_id' => $order->customer_id]);
                        $order->proofEvents()->create(['artwork_id' => $proof->id, 'action' => 'sent', 'comment' => 'Proof v'.$version.' uploaded by '.auth()->user()->name]);
                        if ($data['notify']) {
                            $order->setStatus(OrderStatus::ProofSent, 'Proof v'.$version.' sent', auth()->id());
                        }
                        Notification::make()->title('Proof v'.$version.' uploaded')->success()->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('open')->label('Open')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Artwork $record) => $record->signedUrl(30, true), true),
                Tables\Actions\Action::make('download')->label('Download')->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Artwork $record) => $record->signedUrl(30), true),
            ]);
    }

    public function getTabs(): array
    {
        return [];
    }
}
