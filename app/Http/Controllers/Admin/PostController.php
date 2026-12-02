<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Http\Requests\Post\PostRequest;
use App\Models\Post\Post;
use App\Models\Post\PostImage;
use App\Models\Post\PostMeta;
use App\Models\Subject;
use App\Models\Tag;
use App\Support\ContentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class PostController extends Controller
{
    /** @var string[] files written during this request (removed again if the save fails) */
    private array $newMediaFiles = [];

    /** @var string[] files replaced or removed by this request (deleted once the save succeeded) */
    private array $oldMediaFiles = [];

    /**
     * Map admin URL prefix → post_type / labels.
     *
     * @return array{label:string,type:string,url:string}
     */
    private function contentTypeConfig()
    {
        $types = [
            'posts' => ['Post', 'post', 'posts'],
            'pages' => ['Page', 'page', 'pages'],
            'sliders' => ['Slider', 'slider', 'sliders'],
            'universities' => ['University', 'university', 'universities'],
            'success-story' => ['Success Story', 'success-story', 'success-story'],
            'events' => ['Event', 'event', 'events'],
            'testimonials' => ['Testimonial', 'testimonial', 'testimonials'],
            'scholarships' => ['Scholarship', 'scholarship', 'scholarships'],
            'services' => ['Service', 'service', 'services'],
            'videos' => ['Video', 'video', 'videos'],
        ];

        foreach ($types as $path => $cfg) {
            if (request()->is($path) || request()->is($path . '/*')) {
                return [
                    'label' => $cfg[0],
                    'type' => $cfg[1],
                    'url' => $cfg[2],
                ];
            }
        }

        return [
            'label' => 'Post',
            'type' => 'post',
            'url' => 'posts',
        ];
    }

    public function index(Request $request)
    {
        $cfg = $this->contentTypeConfig();
        ContentAccess::authorize(Auth::user(), false, $cfg['type']);
        $posts = Post::orderBy('id', 'DESC');
        $data['request'] = $request;

        if ($request->input('subject')) {
            $posts->whereHas('subjects', function ($q) use ($request) {
                $q->where('id', $request->input('subject'));
            });
        }

        if ($request->input('search')) {
            $posts->where(function ($q) use ($request) {
                $q->where('post_title', 'like', '%' . $request->input('search') . '%')
                    ->orWhere('post_name', 'like', '%' . $request->input('search') . '%')
                    ->orWhere('post_content', 'like', '%' . $request->input('search') . '%');
            });
        }

        $posts->where('post_type', $cfg['type']);
        $data['title'] = $cfg['label'] . ' List';
        // Read-only roles (e.g. staff opening universities) get no create/edit/delete buttons
        $data['canManage'] = ContentAccess::allows(Auth::user(), $cfg['type'], true);
        $data['type'] = $cfg['type'];
        $data['url'] = $cfg['url'];

        if ($cfg['type'] === 'university') {
            $data['subjects'] = Subject::all();
        }

        if ($cfg['type'] === 'scholarship') {
            $this->applyScholarshipFilters($posts, $request);

            $data['scholarshipOptions'] = [
                'degree' => \App\Models\ScholarshipFormOption::labels('degree'),
                'intake' => \App\Models\ScholarshipFormOption::labels('intake'),
                'coverage' => \App\Models\ScholarshipFormOption::labels('coverage'),
                'scholarship_type' => \App\Models\ScholarshipFormOption::labels('scholarship_type'),
            ];
        }

        // appends() keeps search/filter values when moving between pages
        $data['posts'] = $posts->with(['user', 'categories', 'subjects', 'postMetas'])
            ->withCount('applications')
            ->paginate(20)
            ->appends($request->query());

        return view('admin.post.index')->with($data);
    }

    public function create()
    {
        $cfg = $this->contentTypeConfig();
        ContentAccess::authorize(Auth::user(), true, $cfg['type']);
        $data['title'] = $cfg['label'] . ' Create';
        $data['type'] = $cfg['type'];
        $data['url'] = $cfg['url'];

        if ($cfg['type'] === 'university') {
            $data['subjects'] = Subject::orderBy('name', 'ASC')->get();
        }

        $data['tags'] = Tag::orderBy('name', 'ASC')->get();
        $data['categories'] = Category::orderBy('name', 'ASC')->get();

        if ($cfg['type'] === 'scholarship') {
            $data['universityOptions'] = Post::where('post_type', 'university')->orderBy('post_title')->get(['id', 'post_title']);
        }

        if ($cfg['type'] === 'university' && $this->canLinkScholarships()) {
            $data['linkableScholarships'] = $this->linkableScholarships();
            $data['selectedScholarshipIds'] = [];
        }

        return view('admin.post.create')->with($data);
    }

    public function store(PostRequest $request)
    {
        // The submitted post_type decides what is created, whichever URL it was posted to
        ContentAccess::authorize(Auth::user(), true, $this->contentTypeConfig()['type'], $request->input('post_type'));

        DB::beginTransaction();
        try {
            $post = new Post();
            $postFillableData = $request->only($post->getFillable());
            $post->fill($postFillableData)->save();
            $post->post_author = Auth::user()->id;

            if ($request->filled('post_excerpt')) {
                $post->post_excerpt = $request->input('post_excerpt');
            }

            if ($request->file('image')) {
                $image = $post->id . '_' . time() . '.' . $request->image->extension();
                $request->image->move(public_path('uploads/posts'), $image);
                $post->image = 'uploads/posts/' . $image;
            }
            $post->save();

            if ($request->post_type == 'university') {
                $post->subjects()->attach($request->subjects);
                $this->saveUniversityMedia($request, $post);
            }
            $post->tags()->attach($request->tags);
            $post->categories()->attach($request->categories);

            if ($request->post_type === 'scholarship') {
                $this->syncScholarshipUniversities($post, $request->input('scholarship_universities', []));
            }

            if ($request->post_type === 'university' && $this->shouldSyncUniversityScholarships($request)) {
                $this->syncUniversityScholarships($post, $request->input('university_scholarships', []));
            }

            if ($request->has('meta')) {
                $data = collect($request->meta)->map(function ($value, $key) use ($post) {
                    return [
                        'post_id' => $post->id,
                        'meta_key' => $key,
                        'meta_value' => $value,
                    ];
                })->values()->toArray();
                PostMeta::insert($data);
            }

            DB::commit();
            \App\Support\PublicContent::forgetCaches();
            return redirect()->back()->with('success', 'Successfully Added');
        } catch (\Throwable $th) {
            DB::rollback();
            $this->discardNewMedia();
            return redirect()->back()->with('error', 'Operation Failed: ' . $th->getMessage());
        }
    }

    public function show($id)
    {
        $cfg = $this->contentTypeConfig();
        $data['post'] = Post::findOrFail($id);
        ContentAccess::authorize(Auth::user(), false, $cfg['type'], $data['post']->post_type);
        $data['title'] = $cfg['label'] . ' View';
        $data['type'] = $cfg['type'];
        $data['url'] = $cfg['url'];

        return view('admin.post.show')->with($data);
    }

    public function edit($id)
    {
        $cfg = $this->contentTypeConfig();
        $data['post'] = Post::with('postMetas')->findOrFail($id);
        ContentAccess::authorize(Auth::user(), true, $cfg['type'], $data['post']->post_type);
        if ($data['post']->post_type === 'university' && PostImage::tableReady()) {
            $data['post']->load('images');
        }
        $data['title'] = $cfg['label'] . ' Edit';
        $data['type'] = $cfg['type'];
        $data['url'] = $cfg['url'];

        if ($cfg['type'] === 'university') {
            $data['subjects'] = Subject::orderBy('name', 'ASC')->get();
        }

        $data['tags'] = Tag::orderBy('name', 'ASC')->get();
        $data['categories'] = Category::orderBy('name', 'ASC')->get();

        if ($cfg['type'] === 'scholarship') {
            $data['universityOptions'] = Post::where('post_type', 'university')->orderBy('post_title')->get(['id', 'post_title']);
            $data['selectedUniversityIds'] = $data['post']->linkedUniversities()->pluck('posts.id')->all();
        }

        if ($cfg['type'] === 'university' && $this->canLinkScholarships()) {
            $data['linkableScholarships'] = $this->linkableScholarships();
            $data['selectedScholarshipIds'] = $data['post']->universityScholarships()->pluck('posts.id')->all();
        }

        return view('admin.post.edit')->with($data);
    }

    public function update(PostRequest $request, $id)
    {
        $post = Post::findOrFail($id);
        // Check the stored type, the URL type and the submitted type (it can change the type)
        ContentAccess::authorize(Auth::user(), true, $post->post_type, $this->contentTypeConfig()['type'], $request->input('post_type'));
        DB::beginTransaction();
        try {
            // Remember the stored image before fill(); the upload is handled separately below
            $originalImage = $post->image;
            $postFillableData = $request->only(array_diff($post->getFillable(), ['image']));
            $post->fill($postFillableData)->save();
            $post->post_author = Auth::user()->id;

            if ($request->filled('post_excerpt')) {
                $post->post_excerpt = $request->input('post_excerpt');
            }

            $oldImageToDelete = null;
            if ($request->file('image')) {
                $oldImageToDelete = $originalImage;
                $image = $post->id . '_' . time() . '.' . $request->image->extension();
                $request->image->move(public_path('uploads/posts'), $image);
                $post->image = 'uploads/posts/' . $image;
            }
            $post->save();

            if ($request->post_type == 'university') {
                $post->subjects()->sync($request->subjects);
                $this->saveUniversityMedia($request, $post);
            }
            $post->tags()->sync($request->tags);
            $post->categories()->sync($request->categories);

            if ($request->post_type === 'scholarship') {
                $this->syncScholarshipUniversities($post, $request->input('scholarship_universities', []));
            }

            if ($request->post_type === 'university' && $this->shouldSyncUniversityScholarships($request)) {
                $this->syncUniversityScholarships($post, $request->input('university_scholarships', []));
            }

            if ($request->has('meta')) {
                foreach ($request->meta as $key => $value) {
                    $post->postMetas()->updateOrCreate(
                        ['meta_key' => $key],
                        ['meta_value' => $value]
                    );
                }
            }

            DB::commit();

            // Remove the replaced upload only after the update is safely saved
            if ($oldImageToDelete && $oldImageToDelete !== $post->image && strpos($oldImageToDelete, 'uploads/posts/') === 0 && strpos($oldImageToDelete, '..') === false) {
                $oldPath = public_path($oldImageToDelete);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            \App\Support\PublicContent::forgetCaches();
            $this->deleteReplacedMedia();
            return redirect()->back()->with('success', 'Successfully Updated');
        } catch (\Throwable $th) {
            DB::rollback();
            $this->discardNewMedia();
            return redirect()->back()->with('error', 'Operation Failed: ' . $th->getMessage());
        }
    }

    public function destroy($id)
    {
        // Authorise on the stored post type before anything is touched (outside the try/catch on purpose)
        ContentAccess::authorize(Auth::user(), true, optional(Post::find($id))->post_type, $this->contentTypeConfig()['type']);

        DB::beginTransaction();
        try {
            $post = Post::findOrFail($id);
            if ($post) {
                if (file_exists(public_path($post->image)) && $post->image != null) {
                    unlink(public_path($post->image));
                }
                $post->delete();
            }
            DB::commit();
            \App\Support\PublicContent::forgetCaches();
            return redirect()->back()->with('success', 'Successfully Deleted');
        } catch (\Throwable $th) {
            DB::rollback();
            $this->discardNewMedia();
            return redirect()->back()->with('error', 'Operation Failed: ' . $th->getMessage());
        }
    }

    /**
     * Link a scholarship to the selected universities and keep the
     * `universities` meta in sync with the real count (no manual number).
     */
    private function syncScholarshipUniversities(Post $post, $ids)
    {
        $candidates = collect((array) $ids)
            ->filter(fn ($id) => ctype_digit((string) $id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // Only keep ids that are real university posts (protects against stale/tampered form data)
        $ids = empty($candidates)
            ? []
            : Post::where('post_type', 'university')->whereIn('id', $candidates)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $post->linkedUniversities()->sync($ids);
        Post::flushLinkedScholarshipMap();

        $post->postMetas()->updateOrCreate(
            ['meta_key' => 'universities'],
            ['meta_value' => (string) count($ids)]
        );
    }

    /**
     * University logo + extra photos (the cover photo stays the normal "image" field).
     * Files are written to uploads/posts; replaced/removed files are only deleted after
     * the database transaction succeeded, new files are removed again if it fails.
     */
    private function saveUniversityMedia(Request $request, Post $post): void
    {
        if ($post->post_type !== 'university') {
            return;
        }

        $wantsLogoChange = $request->hasFile('logo') || $request->boolean('remove_logo');
        if ($wantsLogoChange) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('posts', 'logo')) {
                throw new \RuntimeException('Run the database migrations first (posts.logo is missing).');
            }
            if ($request->hasFile('logo')) {
                if ($post->logo) {
                    $this->oldMediaFiles[] = $post->logo;
                }
                $post->logo = $this->storeMediaFile($request->file('logo'), 'logo_' . $post->id);
            } elseif ($post->logo) {
                $this->oldMediaFiles[] = $post->logo;
                $post->logo = null;
            }
            $post->save();
        }

        $removeIds = array_values(array_filter(array_map('intval', (array) $request->input('remove_gallery_images', []))));
        $hasNewImages = $request->hasFile('gallery_images');
        if (($removeIds || $hasNewImages) && !PostImage::tableReady()) {
            throw new \RuntimeException('Run the database migrations first (post_images is missing).');
        }

        if ($removeIds) {
            foreach (PostImage::where('post_id', $post->id)->whereIn('id', $removeIds)->get() as $row) {
                $this->oldMediaFiles[] = $row->path;
                $row->delete();
            }
        }

        if ($hasNewImages) {
            $order = (int) PostImage::where('post_id', $post->id)->max('sort_order');
            foreach ((array) $request->file('gallery_images') as $i => $file) {
                PostImage::create([
                    'post_id' => $post->id,
                    'path' => $this->storeMediaFile($file, 'gallery_' . $post->id . '_' . $i),
                    'sort_order' => ++$order,
                ]);
            }
        }
    }

    private function storeMediaFile($file, string $prefix): string
    {
        $name = $prefix . '_' . time() . '_' . \Illuminate\Support\Str::random(6) . '.' . $file->extension();
        $file->move(public_path('uploads/posts'), $name);
        $path = 'uploads/posts/' . $name;
        $this->newMediaFiles[] = $path;

        return $path;
    }

    /** Save failed: remove the files written during this request. */
    private function discardNewMedia(): void
    {
        $this->deleteMediaFiles($this->newMediaFiles);
        $this->newMediaFiles = [];
        $this->oldMediaFiles = [];
    }

    /** Save succeeded: remove the files that were replaced or removed. */
    private function deleteReplacedMedia(): void
    {
        $this->deleteMediaFiles($this->oldMediaFiles);
        $this->oldMediaFiles = [];
    }

    private function deleteMediaFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && strpos($path, 'uploads/posts/') === 0 && strpos($path, '..') === false && is_file(public_path($path))) {
                @unlink(public_path($path));
            }
        }
    }

    /** Linking scholarships from a university page needs the same rights as editing scholarships. */
    private function canLinkScholarships(): bool
    {
        return ContentAccess::allows(Auth::user(), 'scholarship', true);
    }

    /**
     * Only sync when the form really had the checklist (hidden marker) and the user may manage
     * scholarships; any other form or role leaves the existing links alone.
     */
    private function shouldSyncUniversityScholarships(Request $request): bool
    {
        return $request->boolean('university_scholarships_submitted') && $this->canLinkScholarships();
    }

    private function linkableScholarships()
    {
        return Post::where('post_type', 'scholarship')
            ->orderBy('post_title')
            ->get(['id', 'post_title', 'status']);
    }

    /**
     * Link a university to the selected scholarships (same pivot as the scholarship form) and
     * refresh the `universities` count meta of every scholarship whose links changed.
     */
    private function syncUniversityScholarships(Post $university, $ids)
    {
        $candidates = collect((array) $ids)
            ->filter(fn ($id) => ctype_digit((string) $id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // Only real scholarship posts (protects against stale/tampered form data)
        $ids = empty($candidates)
            ? []
            : Post::where('post_type', 'scholarship')->whereIn('id', $candidates)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $before = $university->universityScholarships()->pluck('posts.id')->map(fn ($id) => (int) $id)->all();
        $university->universityScholarships()->sync($ids);
        Post::flushLinkedScholarshipMap();

        foreach (array_unique(array_merge($before, $ids)) as $scholarshipId) {
            $scholarship = Post::where('post_type', 'scholarship')->find($scholarshipId);
            if (!$scholarship) {
                continue;
            }
            $scholarship->postMetas()->updateOrCreate(
                ['meta_key' => 'universities'],
                ['meta_value' => (string) DB::table('scholarship_university')->where('scholarship_id', $scholarshipId)->count()]
            );
        }
    }

    /**
     * Scholarship list filters: degree / intake / coverage / type (exact match)
     * and state = active | expired | draft.
     */
    private function applyScholarshipFilters($query, Request $request)
    {
        $today = now()->toDateString();

        foreach (['degree', 'intake', 'coverage', 'scholarship_type'] as $key) {
            $value = trim((string) $request->input($key, ''));
            if ($value !== '') {
                $query->whereHas('postMetas', function ($m) use ($key, $value) {
                    $m->where('meta_key', $key)->where('meta_value', $value);
                });
            }
        }

        $isVisible = function ($q) {
            $q->whereNull('status')->orWhere('status', 1);
        };

        $hasExpiredDeadline = function ($q) use ($today) {
            $q->whereHas('postMetas', function ($m) use ($today) {
                $m->where('meta_key', 'deadline')
                    ->where('meta_value', '!=', '')
                    ->where('meta_value', '<', $today);
            });
        };

        switch ($request->input('state')) {
            case 'draft':
                $query->whereNotNull('status')->where('status', '!=', 1);
                break;
            case 'expired':
                $query->where($isVisible)->where($hasExpiredDeadline);
                break;
            case 'active':
                $query->where($isVisible)->whereDoesntHave('postMetas', function ($m) use ($today) {
                    $m->where('meta_key', 'deadline')
                        ->where('meta_value', '!=', '')
                        ->where('meta_value', '<', $today);
                });
                break;
        }
    }

    /**
     * Bulk publish / draft for selected scholarships only.
     */
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:publish,draft',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $status = $data['action'] === 'publish' ? 1 : 0;

        $updated = Post::where('post_type', 'scholarship')
            ->whereIn('id', $data['ids'])
            ->update(['status' => $status, 'updated_at' => now()]);

        \App\Support\PublicContent::forgetCaches();

        return redirect()->back()->with('success', "Updated {$updated} scholarship(s).");
    }

    public function exportSeeder()
    {
        $posts = DB::table('posts')->get()->toArray();
        $postsArray = array_map(function ($post) {
            return (array) $post;
        }, $posts);

        $seederContent = "<?php\n\nnamespace Database\\Seeders;\n\nuse Illuminate\\Database\\Seeder;\nuse Illuminate\\Support\\Facades\\DB;\n\nclass PostsTableSeeder extends Seeder\n{\n    public function run()\n    {\n        DB::table('posts')->insert(" . var_export($postsArray, true) . ");\n    }\n}\n";

        $filePath = database_path('seeders/PostsTableSeeder.php');
        File::put($filePath, $seederContent);

        return 'Seeder created at: ' . $filePath;
    }
}
