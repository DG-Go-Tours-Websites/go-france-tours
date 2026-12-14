<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use \App\Concerns\Versioned;

    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'highlights' => 'array', 'itinerary' => 'array', 'inclusions' => 'array', 'exclusions' => 'array', 'overnights' => 'array',
        'is_published' => 'boolean', 'is_featured' => 'boolean', 'is_sample' => 'boolean', 'noindex' => 'boolean',
        'price_from' => 'decimal:2',
        'price_was' => 'decimal:2',
        'rating' => 'decimal:1',
    ];

    /** Related rows kept in the History snapshots. */
    public function versionRelations(): array
    {
        return [
            'images' => $this->hasMany(PackageImage::class)->orderBy('sort')->orderBy('id')->get()->map(fn ($i) => ['path' => $i->path, 'alt' => $i->alt, 'sort' => (int) $i->sort])->all(),
            'faqs' => Faq::where('package_id', $this->id)->orderBy('sort')->orderBy('id')->get()->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer, 'sort' => (int) $f->sort, 'is_active' => (bool) $f->is_active])->all(),
            'travel_styles' => \Illuminate\Support\Facades\DB::table('package_travel_style')->where('package_id', $this->id)->orderBy('travel_style_id')->pluck('travel_style_id')->all(),
            'destinations' => \Illuminate\Support\Facades\DB::table('destination_package')->where('package_id', $this->id)->orderBy('destination_id')->pluck('destination_id')->all(),
        ];
    }

    public function tourType(): BelongsTo
    {
        return $this->belongsTo(TourType::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * Highlights as [title, text, image] items. Older packages store plain strings (title only, no photo);
     * newer ones store ['title' => .., 'text' => .., 'image' => media path].
     */
    public function highlightItems(): array
    {
        return collect($this->highlights ?? [])->map(fn ($h) => is_array($h)
            ? ['title' => (string) ($h['title'] ?? ''), 'text' => (string) ($h['text'] ?? ''), 'image' => ($h['image'] ?? null) ?: null, 'image2' => ($h['image2'] ?? null) ?: null]
            : ['title' => (string) $h, 'text' => '', 'image' => null, 'image2' => null])->filter(fn ($h) => $h['title'] !== '')->values()->all();
    }

    /** Extra destinations this package is also featured on (besides its main destination_id). */
    public function featuredDestinations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Destination::class);
    }

    /** Published packages listed on a destination's page: its own packages plus the ones ticked to feature there. */
    public function scopeListedOn($q, Destination $destination)
    {
        return $q->where(fn ($w) => $w->where('destination_id', $destination->id)
            ->orWhereHas('featuredDestinations', fn ($f) => $f->whereKey($destination->id)));
    }

    public function travelStyles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(TravelStyle::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PackageImage::class)->orderBy('sort');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->where('is_active', true)->orderBy('sort');
    }

    public function scopePublished($q)
    {
        return $q->where('is_published', true)->orderBy('sort')->orderBy('title');
    }

    public function url(): string
    {
        return route('packages.show', $this->slug);
    }

    /** "12% OFF" badge: the saving between the crossed-out and the current price. */
    public function discountPercent(): ?int
    {
        return $this->hasSale() ? (int) round(100 - $this->price_from / $this->price_was * 100) : null;
    }

    public function coverPath(): ?string
    {
        return $this->images->first()?->path;
    }

    /** True when a higher "was" price is set above the current price. */
    public function hasSale(): bool
    {
        return $this->price_from && $this->price_was && (float) $this->price_was > (float) $this->price_from;
    }

    public function wasLabel(): ?string
    {
        return $this->hasSale() ? 'From '.($this->currency === 'USD' ? '$' : $this->currency.' ').number_format((float) $this->price_was).' pp' : null;
    }

    /** The current price, never prefixed with "From": that word only appears on the crossed-out old price when there is a discount (see wasLabel). */
    public function priceLabel(): string
    {
        return $this->price_from
            ? ($this->currency === 'USD' ? '$' : $this->currency.' ').number_format((float) $this->price_from).' pp'
            : 'Price on request';
    }
}
