<?php

namespace App\Http\Controllers\API;

use App\Models\Post\Post;
use App\Support\ApiCache;
use App\Support\PublicContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ScholarshipController extends BaseController
{
    /**
     * Scholarship posts (post_type=scholarship).
     */
    public function index(Request $request)
    {
        $payload = ApiCache::remember(ApiCache::requestKey($request, 'scholarships.index'), function () use ($request) {
            $perPage = (int) $request->input('per_page', 50);
            $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 50;

            $query = Post::query()
                ->with(['postMetas', 'tags:id,name,slug'])
                ->where('post_type', 'scholarship')
                ->orderBy('post_title');

            PublicContent::scopeActive($query);

            // Expired scholarships are hidden from the list unless ?include_expired=1
            if (!$request->boolean('include_expired')) {
                $this->excludeExpired($query);
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('post_title', 'like', '%' . $search . '%')
                        ->orWhere('post_content', 'like', '%' . $search . '%')
                        ->orWhere('post_name', 'like', '%' . $search . '%')
                        // Also match the searchable meta fields shown on the cards
                        ->orWhereHas('postMetas', function ($m) use ($search) {
                            $m->whereIn('meta_key', ['city', 'program_id', 'degree', 'scholarship_type', 'intake'])
                                ->where('meta_value', 'like', '%' . $search . '%');
                        });
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            // Filter values are exact option labels (see /scholarships/options)
            $exactMetaFilters = [
                'degree' => 'degree',
                'scholarship_type' => 'scholarship_type',
                'intake' => 'intake',
                'coverage' => 'coverage',
                'teaching_language' => 'teaching_language',
                'city' => 'city',
            ];
            foreach ($exactMetaFilters as $param => $metaKey) {
                $value = trim((string) $request->input($param, ''));
                if ($value === '') {
                    continue;
                }
                $query->whereHas('postMetas', function ($q) use ($metaKey, $value) {
                    $q->where('meta_key', $metaKey)->where('meta_value', $value);
                });
            }

            $paginator = $query->paginate($perPage);
            $items = collect($paginator->items())->map(function ($post) {
                return $this->mapScholarship(PublicContent::sanitizePost($post));
            });

            return [
                'scholarships' => [
                    'data' => $items,
                    'total' => $paginator->total(),
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'last_page' => $paginator->lastPage(),
                ],
            ];
        });

        return $this->sendResponse($payload, 'successfully.', 60);
    }

    /**
     * Single scholarship by id or slug.
     */
    public function show($id)
    {
        $payload = ApiCache::remember('scholarships.show:' . md5((string) $id), function () use ($id) {
            $post = $this->resolvePost($id);

            if (!$post || $post->post_type !== 'scholarship' || !PublicContent::isActive($post)) {
                return null;
            }

            $post->load(['postMetas', 'tags:id,name,slug']);
            PublicContent::sanitizePost($post);

            $universities = $this->relatedUniversities($post);

            return [
                'scholarship' => $this->mapScholarship($post),
                'universities' => PublicContent::sanitizePosts($universities)->values(),
                // Only universities the admin linked; the apply form offers exactly these
                'applicable_universities' => $this->linkedUniversityOptions($post),
            ];
        });

        if (!$payload) {
            return $this->sendError('Scholarship not found.', ['error' => 'Scholarship not found.'], 404);
        }

        return $this->sendResponse($payload, 'successfully.', 60);
    }

    /**
     * Admin-linked, visible universities as id + name (used by the apply form dropdown).
     *
     * @param  Post  $post
     * @return array<int, array{id: int, name: string}>
     */
    private function linkedUniversityOptions(Post $post)
    {
        if (!Schema::hasTable('scholarship_university')) {
            return [];
        }

        $linked = PublicContent::scopeActive($post->linkedUniversities())
            ->where('post_type', 'university')
            ->orderBy('posts.post_title')
            ->get(['posts.id', 'posts.post_title']);

        return $linked->map(function ($uni) {
            return ['id' => (int) $uni->id, 'name' => (string) $uni->post_title];
        })->values()->all();
    }

    /**
     * Admin-linked universities first; otherwise city-matched, then scholarship-tagged ones.
     *
     * @param  Post  $post
     * @return \Illuminate\Support\Collection
     */
    private function relatedUniversities(Post $post)
    {
        // 1) Universities the admin explicitly linked to this scholarship.
        // Guarded so the public API keeps working if the pivot migration has not run yet.
        if (Schema::hasTable('scholarship_university')) {
            $linked = PublicContent::scopeActive($post->linkedUniversities())
                ->where('post_type', 'university')
                ->with(['categories:id,name,slug', 'tags:id,name,slug', 'subjects:id,name', 'postMetas'])
                ->orderBy('posts.id')
                ->get();

            if ($linked->count()) {
                return $linked;
            }
        }

        // 2) Fallback: city-matched, then scholarship-tagged universities
        $city = trim((string) $post->getMeta('city', ''));
        $base = Post::query()
            ->with(['categories:id,name,slug', 'tags:id,name,slug', 'subjects:id,name', 'postMetas'])
            ->where('post_type', 'university');
        PublicContent::scopeActive($base);

        if ($city !== '') {
            $slug = Str::slug($city);
            $byCity = (clone $base)
                ->whereHas('categories', function ($q) use ($city, $slug) {
                    $q->where('categories.name', $city)
                        ->orWhere('categories.slug', $slug)
                        ->orWhere('categories.name', 'like', '%' . $city . '%');
                })
                ->orderByDesc('id')
                ->limit(12)
                ->get();

            if ($byCity->count()) {
                return $byCity;
            }
        }

        return $base
            ->where(function ($q) {
                $q->whereHas('postMetas', function ($mq) {
                    $mq->where('meta_key', 'scholarship')
                        ->whereIn('meta_value', ['1', 'yes', 'true', 'Yes', 'True']);
                })
                    ->orWhereHas('tags', function ($tq) {
                        $tq->where('name', 'like', '%scholarship%');
                    })
                    ->orWhere('post_title', 'like', '%scholarship%');
            })
            ->orderByDesc('id')
            ->limit(12)
            ->get();
    }

    /**
     * @param  string|int  $id
     * @return Post|null
     */
    private function resolvePost($id)
    {
        $raw = (string) $id;

        if (ctype_digit($raw)) {
            return Post::find($raw);
        }

        // Exact slug wins, so a slug like "2026-csc" is never mistaken for post id 2026.
        $bySlug = Post::where('post_name', $raw)->first();
        if ($bySlug) {
            return $bySlug;
        }

        // Legacy "{id}-{slug}" links
        if (preg_match('/^(\d+)/', $raw, $m)) {
            return Post::find($m[1]);
        }

        return null;
    }

    /**
     * Keep scholarships with no deadline, or a deadline today/later.
     * Deadlines are stored as Y-m-d strings, so string comparison is safe.
     */
    private function excludeExpired($query)
    {
        $today = now()->toDateString();

        $query->where(function ($q) use ($today) {
            $q->whereDoesntHave('postMetas', function ($m) {
                $m->where('meta_key', 'deadline')->where('meta_value', '!=', '');
            })->orWhereHas('postMetas', function ($m) use ($today) {
                $m->where('meta_key', 'deadline')->where('meta_value', '>=', $today);
            });
        });
    }

    /**
     * @param  Post  $post
     * @return bool
     */
    private function isExpired(Post $post)
    {
        $deadline = trim((string) $post->getMeta('deadline', ''));

        return $deadline !== '' && $deadline < now()->toDateString();
    }

    /**
     * @param  Post  $post
     * @return array
     */
    private function mapScholarship(Post $post)
    {
        $coverage = $post->getMeta('coverage', 'Varies');
        $uniCount = (int) $post->getMeta('universities', 0);
        $desc = $post->post_excerpt ?: strip_tags((string) $post->post_content);

        return [
            'id' => $post->id,
            'slug' => $post->post_name,
            'name' => $post->post_title,
            'coverage' => $coverage,
            'universities' => $uniCount,
            'desc' => $desc,
            // post_content is already cleaned by PublicContent::sanitizePost()
            'content' => $post->post_content,
            'image' => $post->image_url,
            'status' => $post->status,
            'city' => $post->getMeta('city', ''),
            'program_id' => $post->getMeta('program_id', ''),
            'degree' => $post->getMeta('degree', ''),
            'teaching_language' => $post->getMeta('teaching_language', ''),
            'intake' => $post->getMeta('intake', ''),
            'scholarship_type' => $post->getMeta('scholarship_type', ''),
            'deadline' => $post->getMeta('deadline', ''),
            'eligibility' => $this->metaLines($post, 'eligibility'),
            'documents' => $this->metaLines($post, 'documents_required'),
            'is_expired' => $this->isExpired($post),
        ] + \App\Support\ScholarshipMeta::publicFields($post);
    }

    /**
     * Textarea meta (one item per line) as a clean list for the public site.
     *
     * @param  Post  $post
     * @param  string  $key
     * @return array<int, string>
     */
    private function metaLines(Post $post, $key)
    {
        $raw = (string) $post->getMeta($key, '');
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }
}
