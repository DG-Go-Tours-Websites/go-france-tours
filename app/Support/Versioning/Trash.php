<?php

namespace App\Support\Versioning;

use App\Models;
use App\Services\ImageService;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** The soft-deleted content: listing, putting back and deleting for good. Enquiries are not part of this. */
class Trash
{
    public const KEEP_DAYS = 60;

    /** URL key => model. Packages come first: deleting them can free a tour type or destination. */
    public const TYPES = [
        'package' => Models\Package::class, 'post' => Models\Post::class, 'testimonial' => Models\Testimonial::class, 'faq' => Models\Faq::class,
        'team-member' => Models\TeamMember::class, 'quiz-step' => Models\QuizStep::class, 'snippet' => Models\CodeSnippet::class,
        'tour-type' => Models\TourType::class, 'destination' => Models\Destination::class, 'travel-style' => Models\TravelStyle::class,
        'media' => Models\Media::class,
    ];

    public static function query(string $type): Builder
    {
        $query = self::TYPES[$type]::onlyTrashed();

        // a package's own FAQs live and die with the package
        return $type === 'faq' ? $query->whereNull('package_id') : $query;
    }

    public static function find(string $type, int $id): Model
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::query($type)->findOrFail($id);
    }

    public static function label(Model $m): string
    {
        return (string) ($m->title ?? $m->name ?? $m->question ?? $m->alt ?? $m->key ?? '#'.$m->getKey());
    }

    /** Takes the item out of the Trash unchanged, apart from running its rich text through the sanitiser again. */
    public static function restore(Model $m): array
    {
        $warnings = [];
        foreach (['description', 'body', 'content'] as $field) {
            if (filled($m->getAttribute($field))) {
                $m->setAttribute($field, Html::clean($m->getAttribute($field)));
            }
        }
        if ($m instanceof Models\Media && ! Storage::disk('public')->exists("{$m->path}-".($m->widths[0] ?? '').'.webp')) {
            $warnings[] = 'The image files are missing from the server: upload the picture again.';
        }
        $m->restore();

        if ($m instanceof Models\Package) {
            foreach ($m->images as $img) {
                if (! Models\Media::where('path', $img->path)->exists()) {
                    $warnings[] = "A gallery photo of this package is missing from Media ({$img->path}).";
                }
            }
        }

        return $warnings;
    }

    /** Why the item cannot be deleted for good yet, or null. */
    public static function blocker(Model $m): ?string
    {
        if (($m instanceof Models\TourType || $m instanceof Models\Destination) && $m->packages()->withTrashed()->exists()) {
            return 'Packages still use it (including packages in the Trash).';
        }
        if ($m instanceof Models\Media && self::mediaInUse($m->path)) {
            return 'The image is still used on the site.';
        }

        return null;
    }

    public static function destroy(Model $m): void
    {
        $m->forceDelete();
        if ($m instanceof Models\Media) {
            app(ImageService::class)->deleteFiles($m); // after the row, so a failed delete keeps the picture
        }
    }

    /** Includes rows in the Trash, which must keep their pictures until they are deleted for good. */
    public static function mediaInUse(string $path): bool
    {
        $checks = [['package_images', 'path'], ['packages', 'og_image'], ['packages', 'map_image'], ['destinations', 'image'], ['tour_types', 'image'],
            ['travel_styles', 'image'], ['team_members', 'image'], ['posts', 'image'], ['pages', 'og_image'], ['settings', 'value']];
        foreach ($checks as [$table, $col]) {
            if (DB::table($table)->where($col, $path)->exists()) {
                return true;
            }
        }
        // paths inside JSON are stored with escaped slashes, rich text with plain ones
        $needle = '%'.basename($path).'%';
        foreach ([['pages', 'data'], ['pages', 'content'], ['posts', 'body'], ['packages', 'highlights'], ['packages', 'itinerary']] as [$table, $col]) {
            if (DB::table($table)->where($col, 'like', $needle)->exists()) {
                return true;
            }
        }

        return false;
    }
}
