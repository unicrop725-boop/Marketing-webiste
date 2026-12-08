<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'new_tab' => 'boolean',
    ];

    public function children() { return $this->hasMany(MenuItem::class, 'parent_id')->where('is_active', true)->orderBy('sort'); }
    public function parent() { return $this->belongsTo(MenuItem::class, 'parent_id'); }
    public function getParentLabelAttribute() { return optional($this->parent)->label; }
}
