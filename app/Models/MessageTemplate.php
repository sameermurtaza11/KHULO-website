<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $guarded = [];

    protected $casts = ['auto_send' => 'boolean', 'is_active' => 'boolean'];

    public static function render(?string $text, array $vars): string
    {
        $text ??= '';
        foreach ($vars as $k => $v) {
            $text = str_replace('{'.$k.'}', (string) $v, $text);
        }

        return $text;
    }
}
