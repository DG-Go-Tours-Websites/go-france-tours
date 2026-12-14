<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizStep extends Model
{
    use \App\Concerns\Versioned;
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function versionRelations(): array
    {
        return ['options' => QuizOption::where('quiz_step_id', $this->id)->orderBy('sort')->orderBy('id')->get()
            ->map(fn ($o) => ['label' => $o->label, 'icon' => $o->icon, 'sort' => (int) $o->sort, 'is_active' => (bool) $o->is_active])->all()];
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class)->orderBy('sort');
    }

    public function activeOptions(): HasMany
    {
        return $this->hasMany(QuizOption::class)->where('is_active', true)->orderBy('sort');
    }

    /** Active steps with active options, shaped for the Alpine quiz. */
    public static function forQuiz(): array
    {
        return static::where('is_active', true)->orderBy('sort')->with('activeOptions')->get()
            ->filter(fn ($s) => $s->activeOptions->isNotEmpty())
            ->map(fn ($s) => [
                'key' => $s->key, 'question' => $s->question, 'type' => $s->type,
                'options' => $s->activeOptions->map(fn ($o) => ['label' => $o->label, 'icon' => $o->icon, 'svg' => \App\Support\QuizIcons::svg($o->icon), 'img' => str_starts_with((string) $o->icon, '/') ? $o->icon : null])->values()->all(),
            ])->values()->all();
    }
}
