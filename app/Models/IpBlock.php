<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpBlock extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['blocked_until' => 'datetime', 'alerted_at' => 'datetime'];
    }

    public function scopeActive($q)
    {
        return $q->where(fn ($w) => $w->whereNull('blocked_until')->orWhere('blocked_until', '>', now()));
    }
}
