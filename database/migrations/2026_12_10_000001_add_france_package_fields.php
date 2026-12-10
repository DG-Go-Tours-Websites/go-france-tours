<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Package fields shown on gofrancetours.com: route map, "booked this month", "people going" and the overnights note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $t) {
            $t->string('map_image')->nullable()->after('overnights');
            $t->string('overnight_note', 500)->nullable()->after('overnights');
            $t->unsignedInteger('booked_month')->nullable()->after('overnights');
            $t->string('booked_total', 12)->nullable()->after('overnights');
        });
        // FAQ page headings, as on the source ("Booking & Payments" ...)
        Schema::table('faqs', fn (Blueprint $t) => $t->string('group', 80)->nullable()->after('answer'));
    }

    public function down(): void
    {
        Schema::table('faqs', fn (Blueprint $t) => $t->dropColumn('group'));
        Schema::table('packages', fn (Blueprint $t) => $t->dropColumn(['map_image', 'overnight_note', 'booked_month', 'booked_total']));
    }
};
