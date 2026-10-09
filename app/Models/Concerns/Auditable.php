<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/** Records create/update/delete in the audit log (admin accountability). */
trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) use ($event) {
                $hidden = ['password', 'remember_token', 'two_factor_secret', 'updated_at', 'created_at'];
                $new = $event === 'deleted' ? null : collect($model->getAttributes())->except($hidden)->all();
                $old = null;
                if ($event === 'updated') {
                    $changed = collect($model->getChanges())->except($hidden)->keys();
                    if ($changed->isEmpty()) {
                        return;
                    }
                    $old = collect($model->getOriginal())->only($changed)->all();
                    $new = collect($model->getAttributes())->only($changed)->all();
                } elseif ($event === 'deleted') {
                    $old = collect($model->getAttributes())->except($hidden)->all();
                }

                AuditLog::create([
                    'user_id' => Auth::guard('web')->id(),
                    'event' => $event,
                    'auditable_type' => $model->getMorphClass(),
                    'auditable_id' => $model->getKey(),
                    'old_values' => $old,
                    'new_values' => $new,
                    'ip' => request()?->ip(),
                ]);
            });
        }
    }
}
