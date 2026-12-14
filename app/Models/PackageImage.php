<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageImage extends Model
{
    use \App\Concerns\Versioned;

    protected $guarded = [];

    public function versionRoot(): Model
    {
        return Package::withTrashed()->find($this->package_id) ?? $this;
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
