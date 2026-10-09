<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\ContentPageResource\Pages;
use App\Models\ContentPage;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContentPageResource extends Resource
{
    use RoleGated;

    protected static string $area = 'content';

    protected static ?string $model = ContentPage::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;


    protected static ?string $navigationLabel = 'Pages (industries, policies)';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->required(),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->helperText('URL: /your-slug'),
            Forms\Components\Select::make('type')->options(['industry' => 'Industry landing page', 'policy' => 'Policy', 'page' => 'General page'])->required()->default('page'),
            Forms\Components\Select::make('product_slug')->label('CTA product')->options(fn () => \App\Models\Product::where('type', 'custom')->pluck('name', 'slug'))->placeholder('None'),
            Forms\Components\TextInput::make('hero_heading')->columnSpanFull(),
            Forms\Components\TextInput::make('hero_sub')->columnSpanFull(),
            Forms\Components\RichEditor::make('body')->columnSpanFull(),
            Forms\Components\Repeater::make('faqs')->schema([Forms\Components\TextInput::make('q')->label('Question')->required(), Forms\Components\Textarea::make('a')->label('Answer')->required()])->columnSpanFull()->defaultItems(0),
            Forms\Components\TextInput::make('meta_title'),
            Forms\Components\TextInput::make('meta_description'),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->columns([
            Tables\Columns\TextColumn::make('title')->searchable(),
            Tables\Columns\TextColumn::make('slug')->prefix('/'),
            Tables\Columns\TextColumn::make('type')->badge(),
            Tables\Columns\ToggleColumn::make('is_active')->label('Live'),
        ])->filters([Tables\Filters\SelectFilter::make('type')->options(['industry' => 'Industry', 'policy' => 'Policy', 'page' => 'Page'])])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageContentPages::route('/')];
    }
}
