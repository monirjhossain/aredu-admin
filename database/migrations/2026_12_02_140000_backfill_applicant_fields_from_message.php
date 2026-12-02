<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Old scholarship applications only had the applicant details inside the free-text
 * `message` ("Gender: Male", "Birthday: 2000-01-31", ...). Copy them into the new columns
 * so the admin list, filters and CSV export are not blank for those rows.
 *
 * - Only fills columns that are still empty (never overwrites).
 * - Leaves `message` untouched.
 * - Safe to run more than once.
 */
return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('inquiries') || !Schema::hasColumn('inquiries', 'message')) {
            return;
        }

        foreach (['gender', 'birth_date', 'passport_no', 'additional_note', 'year'] as $column) {
            if (!Schema::hasColumn('inquiries', $column)) {
                return; // the applicant-fields migration has not run yet
            }
        }

        $hasScholarshipId = Schema::hasColumn('inquiries', 'scholarship_id');

        DB::table('inquiries')
            ->where('message', 'like', 'Scholarship application%')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($hasScholarshipId) {
                foreach ($rows as $row) {
                    $parsed = self::parse((string) $row->message);
                    $update = [];

                    foreach (['gender', 'birth_date', 'passport_no', 'year', 'additional_note'] as $column) {
                        if (isset($parsed[$column]) && ($row->{$column} === null || $row->{$column} === '')) {
                            $update[$column] = $parsed[$column];
                        }
                    }

                    if ($hasScholarshipId && empty($row->scholarship_id)) {
                        $scholarshipId = self::matchScholarship($parsed);
                        if ($scholarshipId) {
                            $update['scholarship_id'] = $scholarshipId;
                        }
                    }

                    if (!empty($update)) {
                        DB::table('inquiries')->where('id', $row->id)->update($update);
                    }
                }
            });
    }

    public function down()
    {
        // Data backfill only; nothing to undo.
    }

    /**
     * Read the labelled lines the old apply form wrote into `message`.
     * The user's note is always the last block, so it is split off first.
     */
    private static function parse(string $message): array
    {
        $message = str_replace(["\r\n", "\r"], "\n", $message);
        $head = $message;
        $out = [];

        if (preg_match('/(?:^|\n)Note: (.*)$/s', $message, $m, PREG_OFFSET_CAPTURE)) {
            $note = trim($m[1][0]);
            if ($note !== '') {
                $out['additional_note'] = $note;
            }
            $head = substr($message, 0, $m[0][1]);
        }

        $line = function (string $label) use ($head) {
            if (preg_match('/^' . preg_quote($label, '/') . ': (.*)$/mi', $head, $m)) {
                $value = trim($m[1]);
                return ($value === '' || $value === '-') ? null : $value;
            }
            return null;
        };

        $gender = $line('Gender');
        if ($gender !== null) {
            $gender = ucfirst(strtolower($gender));
            if (in_array($gender, ['Male', 'Female', 'Other'], true)) {
                $out['gender'] = $gender;
            }
        }

        $birthday = $line('Birthday');
        if ($birthday !== null) {
            $date = DateTime::createFromFormat('Y-m-d', $birthday);
            if ($date && $date->format('Y-m-d') === $birthday && $date < new DateTime('today')) {
                $out['birth_date'] = $birthday;
            }
        }

        $passport = $line('Passport');
        if ($passport !== null) {
            $out['passport_no'] = mb_substr($passport, 0, 60);
        }

        $year = $line('Passing year');
        if ($year !== null) {
            $out['year'] = mb_substr($year, 0, 20);
        }

        $out['_program_id'] = $line('Program ID');
        $out['_program'] = $line('Program');

        return $out;
    }

    /**
     * Link an old application to its scholarship, only when exactly one scholarship matches
     * (Program ID first, then exact title). Anything ambiguous stays unlinked.
     */
    private static function matchScholarship(array $parsed): ?int
    {
        $ids = [];

        if (!empty($parsed['_program_id']) && Schema::hasTable('post_metas')) {
            $ids = DB::table('post_metas')
                ->join('posts', 'posts.id', '=', 'post_metas.post_id')
                ->where('posts.post_type', 'scholarship')
                ->whereNull('posts.deleted_at')
                ->where('post_metas.meta_key', 'program_id')
                ->where('post_metas.meta_value', $parsed['_program_id'])
                ->pluck('posts.id')
                ->unique()
                ->values()
                ->all();
        }

        if (count($ids) !== 1 && !empty($parsed['_program'])) {
            $ids = DB::table('posts')
                ->where('post_type', 'scholarship')
                ->whereNull('deleted_at')
                ->where('post_title', $parsed['_program'])
                ->pluck('id')
                ->all();
        }

        return count($ids) === 1 ? (int) $ids[0] : null;
    }
};
