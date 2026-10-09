<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Bank = 'bank';
    case Raast = 'raast';
    case Jazzcash = 'jazzcash';
    case Easypaisa = 'easypaisa';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on delivery',
            self::Bank => 'Bank transfer',
            self::Raast => 'Raast (IBAN / Raast ID)',
            self::Jazzcash => 'JazzCash',
            self::Easypaisa => 'Easypaisa',
        };
    }

    public function isManualTransfer(): bool
    {
        return $this !== self::Cod;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
