<?php

namespace App\Models\Post;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Extra photo of a post (university gallery). The cover photo stays in posts.image.
 */
class PostImage extends Model
{
    protected $table = 'post_images';

    protected $fillable = ['post_id', 'path', 'sort_order'];

    protected $appends = ['url'];

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function getUrlAttribute()
    {
        return Post::mediaUrl($this->path);
    }

    /** False until the migration has run (live deploys files before the migration). */
    public static function tableReady(): bool
    {
        static $ready = null;

        return $ready ??= Schema::hasTable('post_images');
    }
}
