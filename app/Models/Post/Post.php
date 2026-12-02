<?php

namespace App\Models\Post;

use App\Models\Category;

use App\Models\Student\Student;
use App\Models\Subject;
use App\Models\Tag;
use App\Models\Post\PostMeta;
use App\Models\User;
use App\Traits\ModelSearchAble;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory, ModelSearchAble, SoftDeletes;

    protected $table = 'posts';
    protected $fillable = [
        'post_author',
        'post_content',
        'post_title',
        'post_name',
        'post_excerpt',
        'post_status',
        'comment_status',
        'ping_status',
        'post_type',
        'post_mime_type',
        'comment_count',
        'image',
        'status',
    ];

    protected $appends = ['image_url', 'logo_url', 'gallery_images', 'linked_scholarships'];

    /** Public URL of an uploaded file path (absolute URLs are kept as they are). */
    public static function mediaUrl($path)
    {
        if (empty($path)) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return rtrim(config('app.url'), '/') . '/' . ltrim($path, '/');
    }

    /** University logo (shown next to the name). Null until posts.logo exists / is set. */
    public function getLogoUrlAttribute()
    {
        return static::mediaUrl($this->attributes['logo'] ?? null);
    }

    /** Extra university photos as [{id, url}]; only filled when the images relation is loaded. */
    public function getGalleryImagesAttribute()
    {
        if (!$this->relationLoaded('images')) {
            return [];
        }

        return $this->getRelation('images')
            ->map(fn ($img) => ['id' => $img->id, 'url' => $img->url])
            ->values()
            ->all();
    }

    public function images()
    {
        return $this->hasMany(PostImage::class, 'post_id')->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute()
    {
        if (empty($this->image)) {
            return null;
        }

        if (preg_match('#^https?://#i', $this->image)) {
            return $this->image;
        }

        return rtrim(config('app.url'), '/') . '/' . ltrim($this->image, '/');
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($post) {
            $post->post_name = $post->createSlug($post->post_title);
            $post->save();
        });
    }

    /**
     * Write code on Method
     *
     * @return response()
     */
    private function createSlug($title){
        if (static::wherePostName($slug = Str::slug($title))->exists()) {
            $max = static::wherePostTitle($title)->latest('id')->skip(1)->value('post_name');
            if (is_numeric($max[-1])) {
                return preg_replace_callback('/(\d+)$/', function ($mathces) {
                    return $mathces[1] + 1;
                }, $max);
            }

            return "{$slug}-2";
        }

        return $slug;
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'post_author');
    }
    public function students()
    {
        return $this->belongsToMany(Student::class);
    }
    public function subjects()
    {
        return $this->belongsToMany(Subject::class);
    }
    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }
    public function postMetas()
    {
        return $this->hasMany(PostMeta::class, 'post_id');
    }
    public function categories()
    {
        return $this->belongsToMany(Category::class)->orderByDesc('id');
    }

    /**
     * Scholarship posts only: universities this scholarship applies to.
     * Pivot: scholarship_university (scholarship_id, university_id) → posts.id
     */
    public function linkedUniversities()
    {
        return $this->belongsToMany(Post::class, 'scholarship_university', 'scholarship_id', 'university_id');
    }

    /**
     * University posts only: scholarships linked to this university (same pivot, other direction).
     */
    public function universityScholarships()
    {
        return $this->belongsToMany(Post::class, 'scholarship_university', 'university_id', 'scholarship_id');
    }

    /**
     * Inquiries/applications submitted for this scholarship.
     */
    public function applications()
    {
        return $this->hasMany(\App\Models\Inquiry\Inquiry::class, 'scholarship_id');
    }
    public function getMeta($key, $default = null)
    {
        $meta = $this->postMetas->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
    }

    /**
     * Universities that have at least one active scholarship linked in the admin.
     * The only source for the "Scholarship available" flag on the public site.
     */
    public function scopeLinkedToActiveScholarship($query)
    {
        if (!Schema::hasTable('scholarship_university')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('posts.id', function ($q) {
            $q->select('su.university_id')
                ->from('scholarship_university as su')
                ->join('posts as s', 's.id', '=', 'su.scholarship_id')
                ->where('s.post_type', 'scholarship')
                ->where(function ($sq) {
                    $sq->where('s.status', 1)->orWhereNull('s.status');
                })
                ->whereNull('s.deleted_at');
        });
    }

    /** Per-request cache of university id => active linked scholarships. */
    private static $linkedScholarshipMap = null;

    public static function flushLinkedScholarshipMap(): void
    {
        self::$linkedScholarshipMap = null;
    }

    /**
     * [{id, title, slug}] of active scholarships linked to this university.
     * Appended to university JSON so every public endpoint returns the same data.
     */
    public function getLinkedScholarshipsAttribute(): array
    {
        if ($this->post_type !== 'university' || !Schema::hasTable('scholarship_university')) {
            return [];
        }

        if (self::$linkedScholarshipMap === null) {
            self::$linkedScholarshipMap = [];
            $rows = DB::table('scholarship_university as su')
                ->join('posts as s', 's.id', '=', 'su.scholarship_id')
                ->where('s.post_type', 'scholarship')
                ->where(function ($q) {
                    $q->where('s.status', 1)->orWhereNull('s.status');
                })
                ->whereNull('s.deleted_at')
                ->orderBy('s.post_title')
                ->get(['su.university_id', 's.id', 's.post_title', 's.post_name']);

            foreach ($rows as $row) {
                self::$linkedScholarshipMap[(int) $row->university_id][] = [
                    'id' => (int) $row->id,
                    'title' => $row->post_title,
                    'slug' => $row->post_name,
                ];
            }
        }

        return self::$linkedScholarshipMap[(int) $this->id] ?? [];
    }
}
