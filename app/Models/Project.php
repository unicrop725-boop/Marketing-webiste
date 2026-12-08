<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'show_home' => 'boolean',
    ];

    public function getTagListAttribute() { return array_filter(array_map('trim', explode(',', (string) $this->tags))); }
}
