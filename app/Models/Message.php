<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_read' => 'boolean',
        'marketing_opt_in' => 'boolean',
        'consent_at' => 'datetime',
    ];
}
