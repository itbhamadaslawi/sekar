<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

trait HasLog
{
    protected static function bootHasLog(): void
    {
        static::created(function ($model) {
            $model->writeActivityLog('created');
        });

        static::updated(function ($model) {
            if ($model->wasChanged()) {
                $model->writeActivityLog('updated');
            }
        });

        static::deleted(function ($model) {
            $model->writeActivityLog('deleted');
        });
    }

    protected function writeActivityLog(string $event): void
    {
        $excluded = [
            'password',
            'remember_token',
            'updated_at',
        ];

        $properties = [];

        if ($event === 'created') {
            $properties['attributes'] = collect($this->getAttributes())
                ->except($excluded)
                ->all();
        }

        if ($event === 'updated') {
            $changes = collect($this->getChanges())
                ->except($excluded);

            $original = collect($this->getRawOriginal())
                ->only($changes->keys())
                ->except($excluded);

            $properties['old'] = $original->all();
            $properties['attributes'] = $changes->all();
        }

        if ($event === 'deleted') {
            $properties['attributes'] = collect($this->getAttributes())
                ->except($excluded)
                ->all();
        }

        ActivityLog::create([
            'subject_type' => get_class($this),
            'subject_id' => $this->getKey(),

            'causer_type' => Auth::user() ? get_class(Auth::user()) : null,
            'causer_id' => Auth::id(),

            'event' => $event,
            'description' => class_basename($this) . ' ' . $event,

            'properties' => $properties,

            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->fullUrl(),
        ]);
    }
}
