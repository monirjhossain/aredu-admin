<?php

namespace App\Support;

use App\Models\Post\Post;

/**
 * Reads scholarship fee / level meta in one place for the public API.
 */
final class ScholarshipMeta
{
    public const LEVELS = ['A', 'B', 'C', 'D'];

    /**
     * Tuition amount in RMB, or null when empty / not a number.
     *
     * @return float|int|null
     */
    public static function money(Post $post, string $key)
    {
        $raw = trim((string) $post->getMeta($key, ''));

        if ($raw === '' || !is_numeric($raw) || (float) $raw < 0) {
            return null;
        }

        $value = (float) $raw;

        return floor($value) === $value ? (int) $value : round($value, 2);
    }

    /**
     * Scholarship levels (A to D) stored as "A,B" in the meta.
     *
     * @return array<int, string>
     */
    public static function levels(Post $post)
    {
        $stored = array_map('trim', explode(',', (string) $post->getMeta('scholarship_levels', '')));

        return array_values(array_intersect(self::LEVELS, $stored));
    }

    /**
     * Fields shared by every public scholarship payload.
     *
     * @return array<string, mixed>
     */
    public static function publicFields(Post $post)
    {
        return [
            'regular_rmb' => self::money($post, 'regular_rmb'),
            'discount_rmb' => self::money($post, 'discount_rmb'),
            'scholarship_levels' => self::levels($post),
            'scholarship_info' => trim((string) $post->getMeta('scholarship_info', '')),
        ];
    }
}
