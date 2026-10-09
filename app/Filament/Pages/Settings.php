<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RoleGated;
use App\Services\Settings as S;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Settings extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;
    use RoleGated;

    protected static string $area = 'settings';

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.settings';

    protected static ?string $title = 'Site settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(S::all());
    }

    public function form(Form $form): Form
    {
        $groups = ['business' => 'Business & contact', 'payments' => 'Payments, pricing & policies', 'analytics' => 'Analytics & tracking'];
        $tabs = [];
        foreach ($groups as $group => $label) {
            $fields = [];
            foreach (S::definitions() as $key => [$default, $g, $lbl, $type]) {
                if ($g !== $group) {
                    continue;
                }
                $fields[] = match ($type) {
                    'bool' => Forms\Components\Toggle::make($key)->label($lbl)->formatStateUsing(fn ($state) => (bool) (int) $state)->dehydrateStateUsing(fn ($state) => $state ? '1' : '0'),
                    'number' => Forms\Components\TextInput::make($key)->label($lbl)->numeric(),
                    default => Forms\Components\TextInput::make($key)->label($lbl),
                };
            }
            $tabs[] = Forms\Components\Tabs\Tab::make($label)->columns(2)->schema($fields);
        }

        return $form->schema([Forms\Components\Tabs::make()->tabs($tabs)])->statePath('data');
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $key => $value) {
            if (array_key_exists($key, S::definitions())) {
                S::set($key, $value ?? '');
            }
        }
        Notification::make()->title('Settings saved')->success()->send();
    }
}
