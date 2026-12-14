<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogCheckoutGagal extends Model
{
    protected $table = 'log_checkout_gagal';
    
    protected $fillable = [
        'user_id',
        'sumber',
        'payload',
        'alasan',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}