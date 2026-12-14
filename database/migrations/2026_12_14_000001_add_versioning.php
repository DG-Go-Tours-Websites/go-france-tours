<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Roll back and Trash: full before/after snapshots on the History, and soft deletes on the versioned content. */
return new class extends Migration
{
    private const SOFT = ['tour_types', 'destinations', 'travel_styles', 'posts', 'testimonials', 'faqs', 'team_members', 'quiz_steps', 'code_snippets', 'media'];

    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $t) {
            $t->longText('snapshot_before')->nullable();
            $t->longText('snapshot_after')->nullable();
            $t->unsignedBigInteger('restored_from_id')->nullable();
            $t->index(['subject_type', 'subject_id']);
        });

        foreach (self::SOFT as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }
    }

    public function down(): void
    {
        foreach (self::SOFT as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
        Schema::table('activity_logs', function (Blueprint $t) {
            $t->dropIndex(['subject_type', 'subject_id']);
            $t->dropColumn(['snapshot_before', 'snapshot_after', 'restored_from_id']);
        });
    }
};
