<?php

namespace App\Support\Versioning;

use App\Http\Controllers\Admin;
use App\Models;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Puts an item back to the state stored in a History entry. The values are handed to the admin controller's own
 * save method, so validation and the HTML sanitiser are exactly those of a normal save.
 */
class Restorer
{
    private const CLASSES = [
        Models\Package::class, Models\TourType::class, Models\Destination::class, Models\TravelStyle::class, Models\Page::class,
        Models\Post::class, Models\Testimonial::class, Models\Faq::class, Models\TeamMember::class, Models\QuizStep::class,
        Models\CodeSnippet::class, Models\Media::class, Models\Setting::class,
    ];

    private const SLUGGED = [Models\Package::class, Models\TourType::class, Models\Destination::class, Models\TravelStyle::class, Models\Post::class];

    private const CONTROLLERS = [
        Models\TourType::class => Admin\TourTypeController::class, Models\Destination::class => Admin\DestinationController::class,
        Models\TravelStyle::class => Admin\TravelStyleController::class,
    ];

    /** Field => related model, for single ids and id lists. */
    private const LINKS = [
        'tour_type_id' => Models\TourType::class, 'destination_id' => Models\Destination::class, 'travel_style_id' => Models\TravelStyle::class,
    ];

    private const LINK_LISTS = [
        'travel_styles' => Models\TravelStyle::class, 'destinations' => Models\Destination::class,
        'featured_packages' => Models\Package::class, 'member_packages' => Models\Package::class,
    ];

    private const IMAGE_FIELDS = ['image', 'og_image', 'map_image'];

    public readonly ?string $class;

    public readonly ?Model $item;

    public readonly ?array $current;

    public readonly ?array $target;

    public function __construct(public readonly ActivityLog $log, public readonly string $version)
    {
        $class = array_flip(ActivityLog::TYPES)[$log->subject_type] ?? null;
        $this->class = in_array($class, self::CLASSES, true) ? $class : null;
        $this->item = $this->class && $log->subject_id ? (new $this->class)->newQueryWithoutScopes()->find($log->subject_id) : null;
        $this->current = $this->item ? History::snapshot($this->item) : null;
        $this->target = $version === 'before' ? $log->snapshot_before : $log->snapshot_after;
    }

    /** Why this version cannot be restored at all, or null. */
    public function unavailable(): ?string
    {
        return match (true) {
            ! $this->class => 'This kind of record can be viewed but not restored.',
            $this->target === null => 'There is no saved copy of this version.',
            $this->class === Models\Setting::class && $this->settingRules() === null => 'This setting holds a secret or is managed automatically, so it cannot be restored.',
            ! $this->item && in_array($this->class, [Models\Page::class, Models\Media::class, Models\Setting::class], true) => 'This item has been deleted permanently and cannot be rebuilt.',
            default => null,
        };
    }

    /** True when the item no longer exists and restoring builds it again. */
    public function rebuilds(): bool
    {
        return $this->item === null;
    }

    /** Fields that differ from the live item and may be restored. */
    public function fields(): array
    {
        return array_values(array_filter(array_keys($this->target ?? []), fn ($f) => $this->restorable($f)
            && ($this->current === null || ! History::same($this->current[$f] ?? null, $this->target[$f]))));
    }

    /** Secret fields this entry changed: listed, never restored. */
    public function hiddenFields(): array
    {
        return array_keys(array_filter($this->log->changes ?? [], fn ($v) => ($v[0] ?? null) === History::HIDDEN));
    }

    private function restorable(string $field): bool
    {
        if ($field === 'deleted_at' || History::isSecret($field, $this->target) || ($this->target[$field] ?? null) === History::HIDDEN) {
            return false;
        }

        return match ($this->class) {
            Models\Media::class => $field === 'alt',
            Models\Setting::class => $field === 'value',
            Models\Page::class, Models\QuizStep::class => $field !== 'key',   // the key names the page / the quiz answer
            default => true,
        };
    }

    /**
     * The values a restore would save: the live item with the chosen fields replaced, minus anything that
     * points at pictures or records which no longer exist.
     *
     * @return array{0: array, 1: list<string>} the values and the warnings
     */
    public function merged(array $selected): array
    {
        $selected = array_values(array_intersect($selected, $this->fields()));
        $data = $this->current ?? $this->target ?? [];
        foreach ($selected as $f) {
            $data[$f] = $this->target[$f];
        }
        $warnings = [];
        $keep = fn (string $f) => $this->current[$f] ?? null;

        foreach (self::IMAGE_FIELDS as $f) {
            if (filled($data[$f] ?? null) && ! $this->hasImage($data[$f])) {
                $warnings[] = 'The '.str_replace('_', ' ', $f)." {$data[$f]} is missing from Media: it is not restored.";
                $data[$f] = filled($keep($f)) && $this->hasImage($keep($f)) ? $keep($f) : null;
            }
        }
        if ($this->class === Models\Setting::class && str_starts_with((string) ($data['value'] ?? ''), 'media/') && ! $this->hasImage($data['value'])) {
            $warnings[] = "The picture {$data['value']} is missing from Media: the current one is kept.";
            $data['value'] = $keep('value');
        }
        if (filled($data['data']['hero_image'] ?? null) && ! $this->hasImage($data['data']['hero_image'])) {
            $warnings[] = 'The hero photo of this version is missing from Media: the current one is kept.';
            $data['data']['hero_image'] = $keep('data')['hero_image'] ?? null;
        }
        if (in_array('images', $selected, true)) {
            $data['images'] = array_values(array_filter($data['images'] ?? [], function ($row) use (&$warnings) {
                $ok = $this->hasImage($row['path']);
                $ok || $warnings[] = "Gallery photo \"{$row['alt']}\" is missing: it is left out.";

                return $ok;
            }));
        }
        // tour types keep their highlights as plain text; only the package lists carry photos
        foreach (is_array($data['highlights'] ?? null) ? $data['highlights'] : [] as $i => $h) {
            foreach (['image', 'image2'] as $f) {
                if (is_array($h) && filled($h[$f] ?? null) && ! $this->hasImage($h[$f])) {
                    $warnings[] = "A photo of the highlight \"{$h['title']}\" is missing: it is left out.";
                    $data['highlights'][$i][$f] = null;
                }
            }
        }
        foreach (is_array($data['itinerary'] ?? null) ? $data['itinerary'] : [] as $i => $day) {
            if (empty($day['images'])) {
                continue;
            }
            $listed = array_values(array_filter((array) $day['images']));
            $ok = array_values(array_filter($listed, fn ($p) => $this->hasImage($p)));
            if (count($ok) < count($listed)) {
                $warnings[] = 'A photo of the itinerary day "'.($day['title'] ?? '').'" is missing: it is left out.';
                $data['itinerary'][$i]['images'] = $ok;
            }
        }
        foreach (['body', 'description', 'content'] as $f) {
            preg_match_all('~<img[^>]+src="/storage/([^"]+)"~', (string) ($data[$f] ?? ''), $m);
            foreach ($m[1] as $file) {
                if (! Storage::disk('public')->exists($file)) {
                    $warnings[] = "A picture inside the {$f} text is missing ({$file}). It will show as a broken image.";
                }
            }
        }
        foreach (self::LINKS as $f => $model) {
            if (filled($data[$f] ?? null) && ! $model::whereKey($data[$f])->exists()) {
                $warnings[] = ActivityLog::TYPES[$model].' '.$this->nameOf($model, $data[$f]).' no longer exists: that link is not restored.';
                $data[$f] = filled($keep($f)) && $model::whereKey($keep($f))->exists() ? $keep($f) : null;
            }
        }
        foreach (self::LINK_LISTS as $f => $model) {
            if (! isset($data[$f])) {
                continue;
            }
            $found = $model::whereKey($data[$f])->pluck('id')->all();
            foreach (array_diff($data[$f], $found) as $id) {
                $warnings[] = ActivityLog::TYPES[$model].' '.$this->nameOf($model, $id).' no longer exists: that link is left out.';
            }
            $data[$f] = array_values(array_intersect($data[$f], $found));
        }
        if ($this->item && method_exists($this->item, 'trashed') && $this->item->trashed()) {
            $warnings[] = 'This item is in the Trash. Restoring also takes it out of the Trash.';
        }
        if ($this->rebuilds()) {
            $warnings[] = 'This item was deleted permanently. Restoring creates it again as a new item; photos or links it had may be gone.';
        }

        return [$data, array_values(array_unique($warnings))];
    }

    /** Another item already uses the address this version wants. */
    public function slugTaken(?string $slug): bool
    {
        if (! in_array($this->class, self::SLUGGED, true) || blank($slug)) {
            return false;
        }

        return (new $this->class)->newQueryWithoutScopes()->where('slug', $slug)
            ->when($this->item, fn ($q) => $q->whereKeyNot($this->item->getKey()))->exists();
    }

    /**
     * @return array{0: bool, 1: list<string>} whether anything changed, and the warnings
     *
     * @throws ValidationException when the version does not pass today's rules
     */
    public function apply(array $selected, ?string $newSlug = null): array
    {
        if ($why = $this->unavailable()) {
            throw ValidationException::withMessages(['restore' => $why]);
        }
        if ($this->rebuilds()) {
            $selected = $this->fields();
        }
        [$data, $warnings] = $this->merged($selected);
        if (filled($newSlug)) {
            $data['slug'] = Str::slug($newSlug);
        }
        if (in_array($this->class, self::SLUGGED, true) && array_key_exists('slug', $data) && (blank($data['slug']) || $this->slugTaken($data['slug']))) {
            throw ValidationException::withMessages(['new_slug' => 'That address is already used by another item. Enter a different one.']);
        }

        $model = $this->item ?? new $this->class;
        $written = History::$written;
        History::$restoring = $this->log->id;
        try {
            DB::transaction(fn () => History::track($model, function () use ($model, $data, $selected) {
                if ($model->exists && method_exists($model, 'trashed') && $model->trashed()) {
                    $model->restore();
                }
                if ($this->rebuilds() || array_intersect($selected, $this->fields())) {
                    $this->save($model, $data, $selected);
                }
            }));
        } finally {
            History::$restoring = null;
        }

        return [History::$written > $written, $warnings];
    }

    /** Hands the values to the same code a normal admin save uses. */
    private function save(Model $model, array $data, array $selected): void
    {
        $lines = fn ($list) => implode("\n", array_map(fn ($v) => is_array($v) ? (string) ($v['place'] ?? '') : (string) $v, $list ?? []));
        $request = fn (array $input) => tap(Request::create('/admin/restore', 'POST', $this->blanksToNull($input)), fn ($r) => $r->setUserResolver(fn () => auth('admin')->user()));

        switch ($this->class) {
            case Models\Package::class:
                $model->itinerary = $data['itinerary'] ?? [];   // the form has no field for day photos: the save keeps the model's
                app(Admin\PackageController::class)->save($request(array_merge($data, [
                    'featured_destinations' => $data['destinations'] ?? [], 'travel_styles' => $data['travel_styles'] ?? [],
                    'highlights' => (new Models\Package(['highlights' => $data['highlights'] ?? []]))->highlightItems(),
                    'overnights' => $lines($data['overnights'] ?? []), 'inclusions' => $lines($data['inclusions'] ?? []), 'exclusions' => $lines($data['exclusions'] ?? []),
                    'faqs' => array_values(array_filter($data['faqs'] ?? [], fn ($f) => $f['is_active'])),
                    'images' => null,
                ])), $model);
                $this->saveGallery($model, $data['images'] ?? [], in_array('images', $selected, true) || $this->rebuilds());
                break;

            case Models\TourType::class:
            case Models\Destination::class:
            case Models\TravelStyle::class:
                $model->image = $data['image'] ?? null;
                app(self::CONTROLLERS[$this->class])->save($request($data + [
                    'package_picker' => 1, 'package_ids' => $data['featured_packages'] ?? $data['member_packages'] ?? [],
                ]), $model);
                break;

            case Models\Page::class:
                $model->data = $data['data'] ?? null;
                $model->og_image = $data['og_image'] ?? null;
                app(Admin\PageController::class)->update($request($data + ['text' => Arr::only($data['data'] ?? [], array_keys(Admin\PageController::HOME_TEXT))]), $model);
                break;

            case Models\Post::class:
                $model->image = $data['image'] ?? null;
                app(Admin\PostController::class)->save($request($data), $model);
                break;

            case Models\TeamMember::class:
                $model->image = $data['image'] ?? null;
                app(Admin\TeamController::class)->save($request($data), $model);
                break;

            case Models\Testimonial::class:
                $model->fill(app(Admin\TestimonialController::class)->data($request($data)))->save();
                break;

            case Models\Faq::class:
                $place = '';
                foreach (array_keys(Models\Faq::PAGES) as $col) {
                    $place = filled($data[$col] ?? null) ? "$col:{$data[$col]}" : $place;
                }
                $model->fill(app(Admin\FaqController::class)->data($request($data + ['place' => $place])))->save();
                break;

            case Models\CodeSnippet::class:
                $model->fill(app(Admin\SnippetController::class)->data($request($data)))->save();
                break;

            case Models\QuizStep::class:
                $this->saveQuizStep($model, $data, $request);
                break;

            case Models\Media::class:
                $model->update(Validator::make($data, ['alt' => ['required', 'string', 'max:200']])->validate());
                break;

            case Models\Setting::class:
                Validator::make(['value' => $data['value']], ['value' => $this->settingRules()], [], ['value' => $data['key']])->validate();
                Models\Setting::put($data['key'], $data['value']);
                break;
        }
    }

    /** The gallery is uploaded, not typed, so it is rebuilt here with the form's rules for alt text and order. */
    private function saveGallery(Models\Package $package, array $rows, bool $validate): void
    {
        if ($validate) {
            Validator::make(['images' => $rows], [
                'images.*.path' => ['required', 'exists:media,path,deleted_at,NULL'],
                'images.*.alt' => ['required', 'string', 'max:200'],
                'images.*.sort' => ['nullable', 'integer'],
            ])->validate();
        }
        foreach ($rows as $row) {
            Models\PackageImage::create(['package_id' => $package->id] + Arr::only($row, ['path', 'alt', 'sort']));
        }
    }

    private function saveQuizStep(Models\QuizStep $step, array $data, \Closure $request): void
    {
        if (! $step->exists) {
            $new = Validator::make($data, ['key' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:quiz_steps,key']])->validate();
            $step->fill($new + ['question' => $data['question'], 'type' => $data['type'], 'sort' => $data['sort'], 'is_active' => false])->save();
        }
        $ids = $step->options()->pluck('id', 'label')->all();   // keep the row of an answer that is still there
        app(Admin\QuizController::class)->update($request([
            'question' => $data['question'], 'type' => $data['type'], 'sort' => $data['sort'], 'is_active' => $data['is_active'],
            'options' => array_map(fn ($o) => $o + ['id' => $ids[$o['label']] ?? null], $data['options'] ?? []),
        ]), $step);
    }

    private function settingRules(): ?array
    {
        $key = (string) ($this->target['key'] ?? '');
        if ($key === '' || History::isSecret('value', $this->target)) {
            return null;
        }
        $extra = [
            'logo' => ['nullable', 'exists:media,path,deleted_at,NULL'], 'favicon' => ['nullable', 'exists:media,path,deleted_at,NULL'],
            'default_og_image' => ['nullable', 'exists:media,path,deleted_at,NULL'],
            'google_rating_enabled' => ['nullable', 'in:0,1'], 'maintenance_enabled' => ['nullable', 'in:0,1'],
            'ghl_enabled' => ['nullable', 'in:0,1'], 'sheets_enabled' => ['nullable', 'in:0,1'],
            'maintenance_message' => ['nullable', 'string', 'max:600'],
            'ghl_location_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{10,40}$/'],
            'recaptcha_site_key' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{30,60}$/'],
        ];
        $rules = $extra[$key] ?? Admin\SettingController::rules()[$key] ?? null;

        // a blank brand or company name would break the consent text
        return $rules && in_array($key, ['brand_name', 'company_name'], true) ? array_merge(['required'], array_slice($rules, 1)) : $rules;
    }

    private function blanksToNull(array $input): array
    {
        return array_map(fn ($v) => is_array($v) ? $this->blanksToNull($v) : ($v === '' ? null : $v), $input);
    }

    private function hasImage(string $path): bool
    {
        $media = Models\Media::where('path', $path)->first();

        return $media && Storage::disk('public')->exists("{$path}-".($media->widths[0] ?? '').'.webp');
    }

    private function nameOf(string $model, int|string $id): string
    {
        $row = $model::withTrashed()->find($id);

        return $row ? '"'.($row->name ?? $row->title).'"'.($row->trashed() ? ' (in the Trash)' : '') : "#{$id} (deleted)";
    }

    /** A field's value as text for the side-by-side view. */
    public function show(string $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '(empty)';
        }
        if ($value === History::HIDDEN) {
            return '(value hidden)';
        }
        if (isset(self::LINKS[$field])) {
            return $this->nameOf(self::LINKS[$field], $value);
        }
        if (isset(self::LINK_LISTS[$field])) {
            return implode("\n", array_map(fn ($id) => $this->nameOf(self::LINK_LISTS[$field], $id), $value));
        }
        if (str_starts_with($field, 'is_') || $field === 'noindex') {
            return $value ? 'Yes' : 'No';
        }
        if (in_array($field, self::IMAGE_FIELDS, true)) {
            return $value.($this->hasImage($value) ? '' : ' (missing)');
        }
        if (! is_array($value)) {
            return (string) $value;
        }
        $rows = [];
        foreach ($value as $k => $row) {
            $text = is_array($row)
                ? collect($row)->filter(fn ($v) => filled($v))->map(fn ($v, $key) => str_replace('_', ' ', $key).': '.(is_array($v) ? json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'yes' : 'no') : $v)))->implode("\n")
                : (string) $row;
            $rows[] = is_string($k) ? str_replace('_', ' ', $k).': '.$text : $text;
        }

        return implode(is_array(reset($value)) ? "\n\n" : "\n", $rows);
    }
}
