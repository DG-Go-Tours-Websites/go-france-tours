<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizOption extends Model
{
    use \App\Concerns\Versioned;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function versionRoot(): Model
    {
        return QuizStep::withTrashed()->find($this->quiz_step_id) ?? $this;
    }
}
