<?php

namespace App\Models;

use App\Models\Post\Post;
use App\Models\Post\PostMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ScholarshipFormOption extends Model
{
    protected $fillable = ['group', 'label', 'sort'];

    /**
     * Option group => post_metas.meta_key that stores the chosen label.
     * (The "language" group is saved as the "teaching_language" meta.)
     */
    public const META_KEYS = [
        'coverage' => 'coverage',
        'degree' => 'degree',
        'language' => 'teaching_language',
        'intake' => 'intake',
        'scholarship_type' => 'scholarship_type',
    ];

    public static function labels(string $group): array
    {
        return static::query()
            ->where('group', $group)
            ->orderBy('sort')
            ->orderBy('label')
            ->pluck('label')
            ->all();
    }

    /**
     * Number of scholarships (trashed included) that use this option label.
     */
    public function usageCount(): int
    {
        $metaKey = self::META_KEYS[$this->group] ?? null;
        if ($metaKey === null) {
            return 0;
        }

        return PostMeta::query()
            ->where('meta_key', $metaKey)
            ->where('meta_value', $this->label)
            ->whereIn('post_id', Post::withTrashed()->where('post_type', 'scholarship')->select('id'))
            ->count();
    }

    /**
     * Usage counts for all options in one query.
     * Key: "{group}|{lower(label)}" => count
     */
    public static function usageMap(): array
    {
        $metaKeys = array_values(self::META_KEYS);
        $rows = DB::table('post_metas as pm')
            ->join('posts as p', 'p.id', '=', 'pm.post_id')
            ->where('p.post_type', 'scholarship')
            ->whereIn('pm.meta_key', $metaKeys)
            ->groupBy('pm.meta_key', 'pm.meta_value')
            ->select('pm.meta_key', 'pm.meta_value', DB::raw('COUNT(*) as total'))
            ->get();

        $metaToGroup = array_flip(self::META_KEYS);
        $map = [];
        foreach ($rows as $row) {
            $group = $metaToGroup[$row->meta_key] ?? null;
            if ($group === null) {
                continue;
            }
            $map[$group . '|' . mb_strtolower((string) $row->meta_value)] = (int) $row->total;
        }

        return $map;
    }

    public function usageKey(): string
    {
        return $this->group . '|' . mb_strtolower((string) $this->label);
    }

    /**
     * Rename a label in every scholarship that uses the old value.
     * Must run inside a transaction together with the option update.
     */
    public static function renameInUse(string $group, string $oldLabel, string $newLabel): int
    {
        $metaKey = self::META_KEYS[$group] ?? null;
        if ($metaKey === null || $oldLabel === $newLabel) {
            return 0;
        }

        return PostMeta::query()
            ->where('meta_key', $metaKey)
            ->where('meta_value', $oldLabel)
            ->whereIn('post_id', Post::withTrashed()->where('post_type', 'scholarship')->select('id'))
            ->update(['meta_value' => $newLabel]);
    }
}
