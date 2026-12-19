<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use LogsActivity;

    protected $fillable = ['invoice_id', 'user_id', 'amount', 'method', 'reference', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function user()    { return $this->belongsTo(User::class); }
}
