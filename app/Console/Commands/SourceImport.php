<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\ImageService;
use App\Support\Html;
use App\Support\SourceContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the content copied from gofrancetours.com (database/seeders/data/source/*; see
 * docs/reference/CONTENT_SOURCES.md). Photos referenced as "src:YYYY/MM/file" are downloaded once from
 * gofrancetours.com/wp-content/uploads (cached in storage/app/source-cache) and stored in the media library;
 * "public:..." refers to a file in public/. Media.original_name keeps the reference.
 *
 * Idempotent: rows that already exist keep their text (only empty photo fields are filled) unless --refresh is given.
 */
class SourceImport extends Command
{
    protected $signature = 'source:import
        {--only= : Comma list of parts: packages,landings,faqs,team,testimonials,posts}
        {--refresh : Overwrite rows that already exist}
        {--no-images : Do not download photos (rows are imported without them)}';

    protected $description = 'Import the pages, packages, posts, team and reviews copied from gofrancetours.com';

    private const SOURCE = 'https://gofrancetours.com/wp-content/uploads/';

    private array $media = [];

    public function __construct(private ImageService $images)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $only = array_filter(explode(',', (string) $this->option('only')));
        $run = fn (string $part) => ! $only || in_array($part, $only, true);

        // one import at a time (the first full run takes a while: several hundred photos are downloaded and encoded)
        $lock = Cache::lock('source-import:'.implode(',', $only ?: ['all']), 3 * 3600);
        if (! $lock->get()) {
            $this->warn('An import of these parts is already running.');

            return self::SUCCESS;
        }

        $content = new SourceContent($this->image(...), (bool) $this->option('refresh'));

        try {
            $this->option('no-images') || $this->restoreMissing();
            $content->tourTypes();
            $content->destinations();
            $content->travelStyles();
            $run('packages') && $this->info('Packages: '.$content->packages().' written');
            $run('landings') && $this->info('Landing pages: '.$content->landings().' written');
            $run('faqs') && $content->faqs();
            $run('team') && $content->team();
            $run('testimonials') && $content->testimonials();
            $run('posts') && $this->info('Travel guides: '.$content->posts($this->html(...)).' written');
        } finally {
            $lock->release();
        }

        $this->info('Done.');

        return self::SUCCESS;
    }

    /**
     * The database can outlive the files (a fresh clone, a copied database): re-encode every copied photo whose
     * files are gone, under the same path, so packages, pages and post bodies keep working.
     */
    private function restoreMissing(): void
    {
        $disk = Storage::disk('public');
        $missing = Media::get()->filter(fn (Media $m) => preg_match('~^(src|public):~', (string) $m->original_name)
            && collect($m->widths)->contains(fn ($w) => ! $disk->exists("{$m->path}-{$w}.webp")));
        if ($missing->isEmpty()) {
            return;
        }

        $this->info("Restoring {$missing->count()} photos whose files are missing...");
        $restored = 0;
        foreach ($missing as $media) {
            [$kind, $rel] = explode(':', $media->original_name, 2);
            $local = $kind === 'public' ? public_path($rel) : $this->download($rel);
            if (! $local || ! is_file($local)) {
                continue;
            }
            try {
                $this->images->regenerate($media, $local);
                $restored++;
            } catch (\Throwable $e) {
                $this->warn("  photo not readable: $rel ({$e->getMessage()})");
            }
        }
        $this->info("Restored {$restored} of {$missing->count()}.");
    }

    /** "src:2026/05/file.webp" or"public:images/x.webp" -> media path (stored once). Null when it cannot be had. */
    public function image(string $ref, string $alt = ''): ?string
    {
        if (array_key_exists($ref, $this->media)) {
            return $this->media[$ref];
        }
        if ($m = Media::where('original_name', $ref)->first()) {
            return $this->media[$ref] = $m->path;
        }
        if ($this->option('no-images')) {
            return $this->media[$ref] = null;
        }

        [$kind, $rel] = explode(':', $ref, 2);
        $local = $kind === 'public' ? public_path($rel) : $this->download($rel);
        if (! $local || ! is_file($local)) {
            return $this->media[$ref] = null;
        }

        try {
            $alt = $alt ?: Str::headline(preg_replace(['/-\d+x\d+$/', '/-scaled$/', '/[-_]\d+$/', '/[-_][a-f0-9]{13}$/'], '', pathinfo($rel, PATHINFO_FILENAME)));

            return $this->media[$ref] = $this->images->store($local, Str::limit($alt, 250, ''), $ref)->path;
        } catch (\Throwable $e) {
            $this->warn("  photo not readable: $rel ({$e->getMessage()})");

            return $this->media[$ref] = null;
        }
    }

    private function download(string $rel): ?string
    {
        $local = storage_path('app/source-cache/'.$rel);
        if (is_file($local) && filesize($local)) {
            return $local;
        }
        // @mkdir: two imports running side by side can create the same folder at once
        is_dir(dirname($local)) || @mkdir(dirname($local), 0755, true) || is_dir(dirname($local));

        try {
            $res = Http::timeout(90)->withHeaders(['User-Agent' => 'Mozilla/5.0 (content import)'])
                ->sink($local)->get(self::SOURCE.implode('/', array_map('rawurlencode', explode('/', $rel))));
            clearstatcache(true, $local);
            if ($res->successful() && filesize($local)) {
                return $local;
            }
            $this->warn("  photo missing on the source ({$res->status()}): $rel");
        } catch (\Throwable $e) {
            $this->warn("  photo download failed: $rel ({$e->getMessage()})");
        }
        @unlink($local);

        return null;
    }

    /** Post body: <img src="src:..."> -> site-hosted image, then the usual sanitiser. */
    private function html(string $html): ?string
    {
        $html = preg_replace_callback('~<img[^>]*?src="(src:[^"]+)"(?:[^>]*?alt="([^"]*)")?[^>]*>~', function ($m) {
            $path = $this->image($m[1], html_entity_decode($m[2] ?? ''));
            $media = $path ? Media::where('path', $path)->first() : null;
            if (! $media) {
                return '';
            }
            $w = collect($media->widths)->filter(fn ($x) => $x <= 1280)->max() ?? min($media->widths);

            return '<img src="/storage/'.$media->path.'-'.$w.'.webp" alt="'.e($media->alt).'" width="'.$w.'" height="'.(int) round($media->height * $w / $media->width).'" loading="lazy">';
        }, $html);

        return Html::clean(preg_replace('~<figure>\s*</figure>~', '', $html));
    }
}
