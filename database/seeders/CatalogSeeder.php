<?php

namespace Database\Seeders;

use App\Support\SourceContent;
use Illuminate\Database\Seeder;

/**
 * Tour types, destinations, travel styles and the packages copied from gofrancetours.com. Rows that already exist
 * are never overwritten. Photos are filled in by `php artisan source:import`.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $content = SourceContent::offline();
        $content->tourTypes();
        $content->destinations();
        $content->travelStyles();
        $content->packages();
    }
}
