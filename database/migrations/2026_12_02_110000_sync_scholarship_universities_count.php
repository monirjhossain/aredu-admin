<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Old scholarships had a manually typed "universities" meta number.
 * Recalculate it from the real scholarship_university links so the
 * public count matches the linked universities. Safe to run more than once.
 */
class SyncScholarshipUniversitiesCount extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('scholarship_university') || !Schema::hasTable('post_metas')) {
            return;
        }

        $scholarshipIds = DB::table('posts')->where('post_type', 'scholarship')->pluck('id');

        foreach ($scholarshipIds as $id) {
            $count = DB::table('scholarship_university')->where('scholarship_id', $id)->count();

            $existing = DB::table('post_metas')
                ->where('post_id', $id)
                ->where('meta_key', 'universities')
                ->first();

            if ($existing) {
                DB::table('post_metas')->where('id', $existing->id)->update([
                    'meta_value' => (string) $count,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('post_metas')->insert([
                    'post_id' => $id,
                    'meta_key' => 'universities',
                    'meta_value' => (string) $count,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down()
    {
        // Data-only migration: nothing to undo.
    }
}
