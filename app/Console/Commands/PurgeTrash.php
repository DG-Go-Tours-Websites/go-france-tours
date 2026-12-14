<?php

namespace App\Console\Commands;

use App\Support\Versioning\History;
use App\Support\Versioning\Trash;
use Illuminate\Console\Command;

/** Deletes for good what has been in the Trash for more than 60 days. Scheduled daily; enquiries are never touched. */
class PurgeTrash extends Command
{
    protected $signature = 'trash:purge';

    protected $description = 'Permanently delete content that has been in the Trash for more than 60 days';

    public function handle(): int
    {
        $limit = now()->subDays(Trash::KEEP_DAYS);
        $done = $kept = 0;
        History::asSystem(function () use ($limit, &$done, &$kept) {
            foreach (array_keys(Trash::TYPES) as $type) {
                foreach (Trash::query($type)->where('deleted_at', '<', $limit)->get() as $item) {
                    if ($why = Trash::blocker($item)) {
                        $this->warn("Kept {$type} #{$item->getKey()} \"".Trash::label($item)."\": {$why}");
                        $kept++;

                        continue;
                    }
                    History::track($item, fn () => Trash::destroy($item));
                    $done++;
                }
            }
        });
        $this->info("Purged {$done} item(s), kept {$kept}.");

        return self::SUCCESS;
    }
}
