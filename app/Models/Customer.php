<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;
    use LogsActivity;

    protected $fillable = [
        'name', 'type', 'company', 'email', 'phone', 'address', 'city', 'notes',
    ];

    protected $casts = ['type' => 'string'];

    public function scopeSearch($query, $term)
    {
        if ($term) {
            return $query->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        }
        return $query;
    }
}
