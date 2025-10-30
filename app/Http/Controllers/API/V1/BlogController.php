<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Models\BlogTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class BlogController extends Controller
{
    /**
     * Get all blogs with filters, search, and pagination for admin
     */
    public function index(Request $request)
    {
        // Cache key based on request parameters for performance
        $cacheKey = 'admin_blogs_' . md5(serialize($request->only([
            'search', 'status', 'type', 'category_id', 'tag_id', 'featured', 
            'author_id', 'date_from', 'date_to', 'sort_field', 'sort_direction'
        ])));
        
        return Cache::remember($cacheKey, 300, function () use ($request) {
            try {
                // Optimized query with selective field loading
                $query = Blog::select([
                    'id', 'user_id', 'car_id', 'title', 'slug', 'excerpt', 'cover_image',
                    'type', 'status', 'featured', 'view_count', 'reading_time', 'author_name',
                    'published_at', 'created_at', 'updated_at'
                ])
                ->with([
                    'user:id,name',
                    'categories:id,name,slug,color',
                    'tags:id,name,slug,color',
                    'car:id,brand_id,model',
                    'car.brandRelation:id,name'
                ]);
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), "doesn't exist")) {
                    return response()->json([
                        'message' => 'Blog tables not yet created. Please run migrations first.',
                        'error' => 'Database tables missing',
                        'migration_needed' => true,
                        'blogs' => [],
                        'pagination' => [
                            'current_page' => 1, 'last_page' => 1, 'per_page' => 15,
                            'total' => 0, 'from' => null, 'to' => null
                        ]
                    ], 200);
                }
                throw $e;
            }

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                  ->orWhere('excerpt', 'like', "%{$searchTerm}%")
                  ->orWhere('author_name', 'like', "%{$searchTerm}%");
            });
        }

        // Filter by status
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type') && !empty($request->type)) {
            $query->byType($request->type);
        }

        // Filter by category
        if ($request->has('category_id') && !empty($request->category_id)) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->category_id);
            });
        }

        // Filter by tag
        if ($request->has('tag_id') && !empty($request->tag_id)) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('blog_tags.id', $request->tag_id);
            });
        }

        // Filter by featured
        if ($request->has('featured') && $request->featured !== '') {
            $query->where('featured', (bool) $request->featured);
        }

        // Filter by author
        if ($request->has('author_id') && !empty($request->author_id)) {
            $query->where('user_id', $request->author_id);
        }

        // Date range filters
        if ($request->has('date_from') && !empty($request->date_from)) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && !empty($request->date_to)) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sorting
        $sortField = $request->get('sort_field', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        $allowedSortFields = ['title', 'created_at', 'updated_at', 'published_at', 'view_count', 'sort_order'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortDirection);
        }

        // Pagination
        $perPage = min($request->get('per_page', 15), 100); // Max 100 items per page
        $blogs = $query->paginate($perPage);

            // Efficient data transformation
            $transformedBlogs = $blogs->getCollection()->map(function ($blog) {
                return [
                    'id' => $blog->id,
                    'title' => $blog->title,
                    'slug' => $blog->slug,
                    'excerpt' => $blog->excerpt ?: ($blog->content_blocks ? 'Content available' : ''),
                    'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                    'status' => $blog->status,
                    'type' => $blog->type,
                    'featured' => (bool) $blog->featured,
                    'view_count' => $blog->view_count ?? 0,
                    'reading_time' => $blog->reading_time,
                    'author_name' => $blog->author_name ?? $blog->user?->name ?? 'Unknown',
                    'published_at' => $blog->published_at?->format('Y-m-d H:i:s'),
                    'created_at' => $blog->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $blog->updated_at?->format('Y-m-d H:i:s'),
                    'categories' => $blog->categories->map(fn($cat) => [
                        'id' => $cat->id, 'name' => $cat->name, 'slug' => $cat->slug, 'color' => $cat->color
                    ]),
                    'tags' => $blog->tags->map(fn($tag) => [
                        'id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug, 'color' => $tag->color
                    ]),
                    'car' => $blog->car ? [
                        'id' => $blog->car->id,
                        'brand' => $blog->car->brandRelation?->name ?? $blog->car->brand,
                        'model' => $blog->car->model,
                    ] : null,
                ];
            });

            return response()->json([
                'blogs' => $transformedBlogs,
                'pagination' => [
                    'current_page' => $blogs->currentPage(),
                    'last_page' => $blogs->lastPage(),
                    'per_page' => $blogs->perPage(),
                    'total' => $blogs->total(),
                    'from' => $blogs->firstItem(),
                    'to' => $blogs->lastItem(),
                ]
            ]);
        });

    }

    /**
     * Get a specific blog by ID for admin
     */
    public function show($id)
    {
        $blog = Blog::with(['user', 'categories', 'tags', 'car.brandRelation'])->findOrFail($id);

        return response()->json([
            'blog' => [
                'id' => $blog->id,
                'user_id' => $blog->user_id,
                'car_id' => $blog->car_id,
                'title' => $blog->title,
                'slug' => $blog->slug,
                'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                'expo_image' => $blog->expo_image ? asset('storage/' . $blog->expo_image) : null,
                'excerpt' => $blog->excerpt,
                'content_blocks' => $blog->content_blocks,
                'external_url' => $blog->external_url,
                'media' => $blog->media,
                'meta' => $blog->meta,
                'type' => $blog->type,
                'status' => $blog->status,
                'published_at' => $blog->published_at?->format('Y-m-d H:i:s'),
                'featured' => $blog->featured,
                'view_count' => $blog->view_count ?? 0,
                'author_name' => $blog->author_name,
                'seo_title' => $blog->seo_title,
                'seo_description' => $blog->seo_description,
                'seo_keywords' => $blog->seo_keywords,
                'reading_time' => $blog->reading_time,
                'sort_order' => $blog->sort_order,
                'created_at' => $blog->created_at ? $blog->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $blog->updated_at ? $blog->updated_at->format('Y-m-d H:i:s') : null,
                'categories' => $blog->categories,
                'tags' => $blog->tags,
                'car' => $blog->car,
                'author' => $blog->user,
            ]
        ]);
    }

    /**
     * Create a new blog
     */
    public function store(Request $request)
    {
        try {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blogs,slug',
            'excerpt' => 'nullable|string|max:500',
            'content_blocks' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'expo_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'external_url' => 'nullable|url',
            'media' => 'nullable|array',
            'meta' => 'nullable|array',
            'type' => 'required|in:article,news,review,guide,video',
            'status' => 'required|in:draft,published,scheduled,archived',
            'published_at' => 'nullable|date',
            'featured' => 'nullable|boolean',
            'author_name' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'seo_keywords' => 'nullable|string|max:255',
            'reading_time' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer',
            'car_id' => 'nullable|exists:new_cars,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:blog_tags,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $data['user_id'] = Auth::id();
        
        // Decode JSON content_blocks
        if (!empty($data['content_blocks'])) {
            $data['content_blocks'] = json_decode($data['content_blocks'], true);
        }

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            $coverImage = $request->file('cover_image');
            $filename = time() . '_' . Str::random(10) . '.' . $coverImage->getClientOriginalExtension();
            $path = $coverImage->storeAs('blog-covers', $filename, 'public');
            $data['cover_image'] = $path;
        }

        // Handle expo image upload (WebP conversion only)
        if ($request->hasFile('expo_image')) {
            if (class_exists('Intervention\\Image\\Facades\\Image')) {
                $filename = time() . '_' . uniqid() . '.webp';
                $image = Image::make($request->file('expo_image'))
                    ->encode('webp', 85);
                Storage::disk('public')->put('expo-images/' . $filename, $image);
                $data['expo_image'] = 'expo-images/' . $filename;
            } else {
                // Fallback: store without conversion if Intervention Image not installed
                $expoImage = $request->file('expo_image');
                $filename = time() . '_' . uniqid() . '.' . $expoImage->getClientOriginalExtension();
                $path = $expoImage->storeAs('expo-images', $filename, 'public');
                $data['expo_image'] = $path;
            }
        }

        // Auto-generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        // Auto-calculate reading time if content_blocks provided
        if (!empty($data['content_blocks']) && empty($data['reading_time'])) {
            $data['reading_time'] = $this->calculateReadingTime($data['content_blocks']);
        }

        // Auto-set published_at when status is published
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $blog = Blog::create($data);

        // Attach categories
        if (!empty($data['category_ids'])) {
            $blog->categories()->attach($data['category_ids']);
        }

        // Attach tags
        if (!empty($data['tag_ids'])) {
            $blog->tags()->attach($data['tag_ids']);
        }

        return response()->json([
            'message' => 'Blog created successfully',
            'blog' => $blog->load(['categories', 'tags'])
        ], 201);
        
        } catch (\Exception $e) {
            \Log::error('Blog creation failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Failed to create blog',
                'error' => $e->getMessage(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine()
            ], 500);
        }
    }

    /**
     * Update an existing blog
     */
    public function update(Request $request, $id)
    {
        try {
        $blog = Blog::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blogs,slug,' . $blog->id,
            'excerpt' => 'nullable|string|max:500',
            'content_blocks' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'expo_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'external_url' => 'nullable|url',
            'media' => 'nullable|array',
            'meta' => 'nullable|array',
            'type' => 'required|in:article,news,review,guide,video',
            'status' => 'required|in:draft,published,scheduled,archived',
            'published_at' => 'nullable|date',
            'featured' => 'nullable|boolean',
            'author_name' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'seo_keywords' => 'nullable|string|max:255',
            'reading_time' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer',
            'car_id' => 'nullable|exists:new_cars,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'tag_ids' => 'nullable|array',
            'tag_ids.*' => 'exists:blog_tags,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        
        // Decode JSON content_blocks
        if (!empty($data['content_blocks'])) {
            $data['content_blocks'] = json_decode($data['content_blocks'], true);
        }

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            if ($blog->cover_image) {
                Storage::disk('public')->delete($blog->cover_image);
            }
            $coverImage = $request->file('cover_image');
            $filename = time() . '_' . Str::random(10) . '.' . $coverImage->getClientOriginalExtension();
            $path = $coverImage->storeAs('blog-covers', $filename, 'public');
            $data['cover_image'] = $path;
        }

        // Handle expo image upload (WebP conversion only)
        if ($request->hasFile('expo_image')) {
            if ($blog->expo_image) {
                Storage::disk('public')->delete($blog->expo_image);
            }
            if (class_exists('Intervention\\Image\\Facades\\Image')) {
                $filename = time() . '_' . uniqid() . '.webp';
                $image = Image::make($request->file('expo_image'))
                    ->encode('webp', 85);
                Storage::disk('public')->put('expo-images/' . $filename, $image);
                $data['expo_image'] = 'expo-images/' . $filename;
            } else {
                // Fallback: store without conversion if Intervention Image not installed
                $expoImage = $request->file('expo_image');
                $filename = time() . '_' . uniqid() . '.' . $expoImage->getClientOriginalExtension();
                $path = $expoImage->storeAs('expo-images', $filename, 'public');
                $data['expo_image'] = $path;
            }
        }

        // Auto-calculate reading time if content_blocks updated
        if (!empty($data['content_blocks']) && empty($data['reading_time'])) {
            $data['reading_time'] = $this->calculateReadingTime($data['content_blocks']);
        }

        // Auto-set published_at when status changes to published
        if ($data['status'] === 'published' && empty($blog->published_at) && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $blog->update($data);

        // Sync categories
        if (array_key_exists('category_ids', $data)) {
            $blog->categories()->sync($data['category_ids'] ?? []);
        }

        // Sync tags
        if (array_key_exists('tag_ids', $data)) {
            $blog->tags()->sync($data['tag_ids'] ?? []);
        }

        return response()->json([
            'message' => 'Blog updated successfully',
            'blog' => $blog->load(['categories', 'tags'])
        ]);
        
        } catch (\Exception $e) {
            \Log::error('Blog update failed', [
                'blog_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Failed to update blog',
                'error' => $e->getMessage(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine()
            ], 500);
        }
    }

    /**
     * Delete a blog
     */
    public function destroy($id)
    {
        $blog = Blog::findOrFail($id);

        // Delete cover image
        if ($blog->cover_image) {
            Storage::disk('public')->delete($blog->cover_image);
        }

        // Delete expo image
        if ($blog->expo_image) {
            Storage::disk('public')->delete($blog->expo_image);
        }

        $blog->delete();

        return response()->json([
            'message' => 'Blog deleted successfully'
        ]);
    }

    /**
     * Bulk operations
     */
    public function bulkAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete,publish,unpublish,archive,feature,unfeature',
            'blog_ids' => 'required|array|min:1',
            'blog_ids.*' => 'exists:blogs,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $blogIds = $request->blog_ids;
        $action = $request->action;
        $updated = 0;

        switch ($action) {
            case 'delete':
                $blogs = Blog::whereIn('id', $blogIds)->get();
                foreach ($blogs as $blog) {
                    if ($blog->cover_image) {
                        Storage::disk('public')->delete($blog->cover_image);
                    }
                }
                $updated = Blog::whereIn('id', $blogIds)->delete();
                break;

            case 'publish':
                $updated = Blog::whereIn('id', $blogIds)->update([
                    'status' => 'published',
                    'published_at' => now()
                ]);
                break;

            case 'unpublish':
                $updated = Blog::whereIn('id', $blogIds)->update([
                    'status' => 'draft',
                    'published_at' => null
                ]);
                break;

            case 'archive':
                $updated = Blog::whereIn('id', $blogIds)->update(['status' => 'archived']);
                break;

            case 'feature':
                $updated = Blog::whereIn('id', $blogIds)->update(['featured' => true]);
                break;

            case 'unfeature':
                $updated = Blog::whereIn('id', $blogIds)->update(['featured' => false]);
                break;
        }

        return response()->json([
            'message' => "Bulk {$action} completed successfully",
            'updated_count' => $updated
        ]);
    }

    /**
     * Get filter options for admin panel
     */
    public function getFilterOptions()
    {
        return Cache::remember('blog_filter_options', 1800, function () {
            try {
                $categories = Category::active()->withBlogCount()->ordered()->get();
                $tags = BlogTag::withBlogCount()->orderBy('name')->get();
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), "doesn't exist")) {
                    return response()->json([
                        'categories' => [], 'tags' => [], 'authors' => [],
                        'statuses' => [
                            ['value' => 'draft', 'label' => 'Draft'],
                            ['value' => 'published', 'label' => 'Published'],
                            ['value' => 'scheduled', 'label' => 'Scheduled'],
                            ['value' => 'archived', 'label' => 'Archived'],
                        ],
                        'types' => [
                            ['value' => 'article', 'label' => 'Article'],
                            ['value' => 'news', 'label' => 'News'],
                            ['value' => 'review', 'label' => 'Review'],
                            ['value' => 'guide', 'label' => 'Guide'],
                            ['value' => 'video', 'label' => 'Video'],
                        ],
                        'migration_needed' => true
                    ]);
                }
                throw $e;
            }

            $authors = Blog::selectRaw('user_id, users.name as author_name, COUNT(*) as blog_count')
                ->join('users', 'blogs.user_id', '=', 'users.id')
                ->groupBy('user_id', 'users.name')
                ->orderBy('users.name')
                ->get();

            return response()->json([
                'categories' => $categories->map(fn($cat) => [
                    'id' => $cat->id, 'name' => $cat->name, 'color' => $cat->color,
                    'blog_count' => $cat->blogs_count ?? 0
                ]),
                'tags' => $tags->map(fn($tag) => [
                    'id' => $tag->id, 'name' => $tag->name, 'color' => $tag->color,
                    'blog_count' => $tag->blogs_count ?? 0
                ]),
                'authors' => $authors->map(fn($author) => [
                    'id' => $author->user_id, 'name' => $author->author_name,
                    'blog_count' => $author->blog_count
                ]),
                'statuses' => [
                    ['value' => 'draft', 'label' => 'Draft'],
                    ['value' => 'published', 'label' => 'Published'],
                    ['value' => 'scheduled', 'label' => 'Scheduled'],
                    ['value' => 'archived', 'label' => 'Archived'],
                ],
                'types' => [
                    ['value' => 'article', 'label' => 'Article'],
                    ['value' => 'news', 'label' => 'News'],
                    ['value' => 'review', 'label' => 'Review'],
                    ['value' => 'guide', 'label' => 'Guide'],
                    ['value' => 'video', 'label' => 'Video'],
                ]
            ]);
        });
    }

    /**
     * Get a blog by slug for public frontend
     */
    public function getBlog($slug): mixed
    {
        // Only fetch blog if it's an article and published
        $blog = Blog::with([
            'user:id,name,email',
            'categories:id,name,slug',
        ])
        ->where('slug', $slug)
        ->where('type', 'article')    
        ->where('status', 'published')
        ->first();

        if (!$blog) {
            return response()->json(['message' => 'Blog not found'], 404);
        }

        return response()->json([
            'id'          => $blog->id,
            'title'       => $blog->title,
            'slug'        => $blog->slug,
            'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
            'excerpt'     => $blog->excerpt,
            'content'     => $blog->content_blocks,
            'media'       => $blog->media,
            'meta'        => $blog->meta,
            'type'        => $blog->type,
            'status'      => $blog->status,
            'external_url'=> $blog->external_url,
            'created_at'  => $blog->created_at->toDateTimeString(),
            'updated_at'  => $blog->updated_at->toDateTimeString(),
            'categories'  => $blog->categories->map(fn($cat) => [
                'id'   => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
            ]),
        ]);
    }

    /**
     * Get published blogs for public consumption (frontend)
     */
    public function publicIndex(Request $request)
    {
        // Cache key for public blog listing
        $cacheKey = 'public_blogs_' . md5(serialize($request->only([
            'type', 'types', 'search', 'featured', 'category', 'tag', 'sort', 'per_page', 'page'
        ])));
        
        return Cache::remember($cacheKey, 900, function () use ($request) {
            try {
                $query = Blog::select([
                    'id', 'user_id', 'car_id', 'title', 'slug', 'excerpt', 'cover_image',
                    'type', 'status', 'featured', 'view_count', 'reading_time', 'author_name',
                    'external_url', 'created_at', 'updated_at'
                ])
                ->with([
                    'user:id,name,email',
                    'categories:id,name,slug,color',
                    'tags:id,name,slug',
                    'car:id,brand_id,model,manufacture_year',
                    'car.brandRelation:id,name'
                ])
                ->published();

            // Filter by type (news, review, article)
            if ($request->has('type') && !empty($request->type)) {
                if ($request->type === 'news' || $request->type === 'review') {
                    $query->byType($request->type);
                }
            } else if ($request->has('types')) {
                // Handle multiple types like "news,review"
                $types = explode(',', $request->types);
                $query->whereIn('type', array_intersect($types, ['news', 'review', 'article']));
            }

            // Search functionality
            if ($request->has('search') && !empty($request->search)) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('title', 'like', "%{$searchTerm}%")
                      ->orWhere('excerpt', 'like', "%{$searchTerm}%")
                      ->orWhere('author_name', 'like', "%{$searchTerm}%");
                });
            }

            // Filter by featured
            if ($request->has('featured') && $request->featured === 'true' || $request->featured === '1') {
                $query->featured();
            }

            // Filter by category slug
            if ($request->has('category') && !empty($request->category)) {
                $query->whereHas('categories', function ($q) use ($request) {
                    $q->where('categories.slug', $request->category);
                });
            }

            // Filter by tag slug
            if ($request->has('tag') && !empty($request->tag)) {
                $query->whereHas('tags', function ($q) use ($request) {
                    $q->where('blog_tags.slug', $request->tag);
                });
            }

            // Sorting
            $sortBy = $request->get('sort', 'latest');
            switch ($sortBy) {
                case 'oldest':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'popular':
                    $query->orderBy('view_count', 'desc')->orderBy('created_at', 'desc');
                    break;
                case 'featured':
                    $query->orderBy('featured', 'desc')->orderBy('created_at', 'desc');
                    break;
                case 'latest':
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }

            // Pagination
            $perPage = min((int)$request->get('per_page', 12), 50); // Max 50 items per page
            $blogs = $query->paginate($perPage);

                // Optimized data transformation for frontend
                $transformedBlogs = $blogs->getCollection()->map(function ($blog) {
                    return [
                        'id' => $blog->id,
                        'title' => $blog->title,
                        'slug' => $blog->slug,
                        'excerpt' => $blog->excerpt,
                        'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                        'type' => $blog->type,
                        'status' => $blog->status,
                        'featured' => (bool) $blog->featured,
                        'view_count' => $blog->view_count ?? 0,
                        'reading_time' => $blog->reading_time ?? 1,
                        'author_name' => $blog->author_name,
                        'external_url' => $blog->external_url,
                        'created_at' => $blog->created_at->toDateTimeString(),
                        'updated_at' => $blog->updated_at->toDateTimeString(),
                        'categories' => $blog->categories->map(fn($cat) => [
                            'id' => $cat->id, 'name' => $cat->name, 'slug' => $cat->slug,
                            'color' => $cat->color ?? '#116338'
                        ]),
                        'tags' => $blog->tags->map(fn($tag) => [
                            'id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug
                        ]),
                        'author' => $blog->user ? [
                            'id' => $blog->user->id, 'name' => $blog->user->name, 'email' => $blog->user->email
                        ] : null,
                        'car' => $blog->car ? [
                            'id' => $blog->car->id,
                            'brand' => $blog->car->brandRelation?->name ?? $blog->car->brand,
                            'model' => $blog->car->model,
                            'year' => $blog->car->manufacture_year,
                        ] : null,
                    ];
                });

                return response()->json([
                    'data' => $transformedBlogs,
                    'meta' => [
                        'current_page' => $blogs->currentPage(),
                        'last_page' => $blogs->lastPage(),
                        'per_page' => $blogs->perPage(),
                        'total' => $blogs->total(),
                        'from' => $blogs->firstItem(),
                        'to' => $blogs->lastItem(),
                    ],
                    'success' => true
                ]);


            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Failed to fetch blogs',
                    'error' => $e->getMessage(),
                    'data' => [],
                    'meta' => [
                        'current_page' => 1, 'last_page' => 1, 'per_page' => 12,
                        'total' => 0, 'from' => null, 'to' => null
                    ]
                ], 500);
            }
        });
    }

    /**
     * Upload image for Editor.js content blocks
     */
    public function uploadContentImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120'
        ]);

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $filename = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('blog-content', $filename, 'public');

            return response()->json([
                'success' => 1,
                'file' => [
                    'url' => asset('storage/' . $path),
                    'path' => $path
                ]
            ]);
        }

        return response()->json([
            'success' => 0,
            'message' => 'Image upload failed'
        ], 400);
    }

    /**
     * Calculate estimated reading time based on Editor.js content blocks
     */
    private function calculateReadingTime($contentBlocks)
    {
        if (!is_array($contentBlocks) || empty($contentBlocks['blocks'])) {
            return 1;
        }

        $wordCount = 0;
        foreach ($contentBlocks['blocks'] as $block) {
            // Handle different Editor.js block types
            switch ($block['type'] ?? '') {
                case 'paragraph':
                    if (!empty($block['data']['text'])) {
                        $text = strip_tags($block['data']['text']);
                        $wordCount += str_word_count($text);
                    }
                    break;
                    
                case 'header':
                    if (!empty($block['data']['text'])) {
                        $text = strip_tags($block['data']['text']);
                        $wordCount += str_word_count($text);
                    }
                    break;
                    
                case 'list':
                    if (!empty($block['data']['items']) && is_array($block['data']['items'])) {
                        foreach ($block['data']['items'] as $item) {
                            if (is_string($item)) {
                                $text = strip_tags($item);
                                $wordCount += str_word_count($text);
                            }
                        }
                    }
                    break;
                    
                case 'quote':
                    if (!empty($block['data']['text'])) {
                        $text = strip_tags($block['data']['text']);
                        $wordCount += str_word_count($text);
                    }
                    if (!empty($block['data']['caption'])) {
                        $text = strip_tags($block['data']['caption']);
                        $wordCount += str_word_count($text);
                    }
                    break;
                    
                // Add more block types as needed
                default:
                    // For unknown blocks, try to extract text from any text field
                    if (is_array($block['data'] ?? null)) {
                        foreach ($block['data'] as $value) {
                            if (is_string($value)) {
                                $text = strip_tags($value);
                                $wordCount += str_word_count($text);
                            }
                        }
                    }
                    break;
            }
        }

        // Average reading speed: 200 words per minute
        $readingTime = ceil($wordCount / 200);
        return max(1, $readingTime); // Minimum 1 minute
    }
}
