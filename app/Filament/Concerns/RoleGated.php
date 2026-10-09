<?php

namespace App\Filament\Concerns;

/** Restrict an admin resource/page to the roles configured in config/khulo.php (`roles.<area>`). Owner always passes. */
trait RoleGated
{
    public static function roleAllowed(): bool
    {
        $u = auth()->user();

        return $u && ($u->isOwner() || in_array($u->role, config('khulo.roles.'.static::$area, []), true));
    }

    public static function canViewAny(): bool
    {
        return static::roleAllowed();
    }

    public static function canAccess(): bool
    {
        return static::roleAllowed();
    }
}
