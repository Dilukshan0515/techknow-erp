<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            if (!str_starts_with($model->activityLabel(), 'TMP-')) {
                ActivityLog::record('created', $model);
            }
        });

        static::updated(function ($model) {
            $changes = collect($model->getChanges())->except(['updated_at', 'remember_token', 'stock_qty']);
            if ($changes->isEmpty()) {
                return;
            }

            foreach (['order_number', 'build_number', 'purchase_number', 'invoice_number'] as $field) {
                if ($changes->has($field) && str_starts_with((string) $model->getRawOriginal($field), 'TMP-')) {
                    ActivityLog::record('created', $model);

                    return;
                }
            }

            $diff = $changes->mapWithKeys(fn ($new, $key) => [
                $key => $key === 'password' ? ['[hidden]', '[hidden]'] : [$model->getRawOriginal($key), $new],
            ])->all();

            ActivityLog::record('updated', $model, null, ['changes' => $diff]);
        });

        static::deleted(fn ($model) => ActivityLog::record('deleted', $model));
    }

    public function activityLabel(): string
    {
        foreach (['invoice_number', 'order_number', 'purchase_number', 'build_number', 'name', 'key'] as $field) {
            if ($value = $this->getAttribute($field)) {
                return (string) $value;
            }
        }

        if ($this->getAttribute('amount') !== null) {
            return number_format((float) $this->getAttribute('amount'), 2);
        }

        return '#' . $this->getKey();
    }
}
