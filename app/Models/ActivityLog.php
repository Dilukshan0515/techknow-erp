<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id', 'description', 'properties', 'ip_address',
    ];

    protected $casts = ['properties' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?int $userId = null
    ): void {
        try {
            if ($description === null && $subject) {
                $label = method_exists($subject, 'activityLabel') ? $subject->activityLabel() : '#' . $subject->getKey();
                $description = ucfirst($action) . ' ' . Str::headline(class_basename($subject)) . ' ' . $label;
            }

            static::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => Str::limit((string) $description, 250, ''),
                'properties' => $properties ?: null,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
