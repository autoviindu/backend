<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BlogTagController extends Controller
{
    /**
     * Get all blog tags with pagination and search
     */
    public function index(Request $request)
    {
        // Cache key for admin blog tags
        $cacheKey = 'admin_blog_tags_' . md5(serialize($request->only([
            'search', 'sort_field', 'sort_direction', 'per_page', 'page'
        ])));
        
        return Cache::remember($cacheKey, 600, function () use ($request) {
            try {
                // Optimized query with selective fields
                $query = BlogTag::select(['id', 'name', 'slug', 'description', 'color', 'created_at', 'updated_at'])
                    ->withBlogCount();

                // Search functionality with index optimization
                if ($request->filled('search')) {
                    $searchTerm = $request->search;
                    $query->where(function ($q) use ($searchTerm) {
                        $q->where('name', 'like', "{$searchTerm}%")
                          ->orWhere('description', 'like', "%{$searchTerm}%");
                    });
                }

                // Optimized sorting
                $sortField = $request->get('sort_field', 'name');
                $sortDirection = $request->get('sort_direction', 'asc');
                
                $allowedSortFields = ['name', 'created_at', 'updated_at', 'blogs_count'];
                if (in_array($sortField, $allowedSortFields)) {
                    $query->orderBy($sortField, $sortDirection);
                }

                // Pagination
                $perPage = min($request->get('per_page', 15), 100);
                $tags = $query->paginate($perPage);

                // Efficient data transformation
                $transformedTags = $tags->getCollection()->map(fn($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'description' => $tag->description,
                    'color' => $tag->color,
                    'blogs_count' => $tag->blogs_count ?? 0,
                    'created_at' => $tag->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $tag->updated_at?->format('Y-m-d H:i:s'),
                ]);

                return response()->json([
                    'tags' => $transformedTags,
                    'pagination' => [
                        'current_page' => $tags->currentPage(),
                        'last_page' => $tags->lastPage(),
                        'per_page' => $tags->perPage(),
                        'total' => $tags->total(),
                        'from' => $tags->firstItem(),
                        'to' => $tags->lastItem(),
                    ]
                ]);

            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), "doesn't exist")) {
                    return response()->json([
                        'message' => 'Blog tag tables not yet created. Please run migrations first.',
                        'error' => 'Database tables missing',
                        'migration_needed' => true,
                        'tags' => [],
                        'pagination' => [
                            'current_page' => 1, 'last_page' => 1, 'per_page' => 15,
                            'total' => 0, 'from' => null, 'to' => null
                        ]
                    ], 200);
                }
                throw $e;
            }
        });
    }

    /**
     * Get a specific tag by ID
     */
    public function show($id)
    {
        $tag = BlogTag::withBlogCount()->findOrFail($id);

        return response()->json([
            'tag' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'description' => $tag->description,
                'color' => $tag->color,
                'blogs_count' => $tag->blogs_count ?? 0,
                'created_at' => $tag->created_at ? $tag->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $tag->updated_at ? $tag->updated_at->format('Y-m-d H:i:s') : null,
            ]
        ]);
    }

    /**
     * Create a new blog tag
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:blog_tags,name',
            'slug' => 'nullable|string|max:255|unique:blog_tags,slug',
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:7|regex:/^#[a-fA-F0-9]{6}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // Auto-generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $tag = BlogTag::create($data);

        return response()->json([
            'message' => 'Blog tag created successfully',
            'tag' => $tag
        ], 201);
    }

    /**
     * Update an existing blog tag
     */
    public function update(Request $request, $id)
    {
        $tag = BlogTag::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:blog_tags,name,' . $tag->id,
            'slug' => 'nullable|string|max:255|unique:blog_tags,slug,' . $tag->id,
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:7|regex:/^#[a-fA-F0-9]{6}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();

        // Auto-generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $tag->update($data);

        return response()->json([
            'message' => 'Blog tag updated successfully',
            'tag' => $tag->fresh()
        ]);
    }

    /**
     * Delete a blog tag
     */
    public function destroy($id)
    {
        $tag = BlogTag::findOrFail($id);

        // Check if tag has blogs
        $blogCount = $tag->blogs()->count();
        if ($blogCount > 0) {
            return response()->json([
                'message' => "Cannot delete tag. It has {$blogCount} associated blog posts.",
                'error' => 'Tag has associated blogs'
            ], 422);
        }

        $tag->delete();

        return response()->json([
            'message' => 'Blog tag deleted successfully'
        ]);
    }

    /**
     * Bulk operations for blog tags
     */
    public function bulkAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete',
            'tag_ids' => 'required|array|min:1',
            'tag_ids.*' => 'exists:blog_tags,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $tagIds = $request->tag_ids;
        $action = $request->action;
        $updated = 0;

        switch ($action) {
            case 'delete':
                // Check if any tags have blogs
                $tagsWithBlogs = BlogTag::whereIn('id', $tagIds)
                    ->withCount('blogs')
                    ->having('blogs_count', '>', 0)
                    ->get();

                if ($tagsWithBlogs->count() > 0) {
                    $names = $tagsWithBlogs->pluck('name')->join(', ');
                    return response()->json([
                        'message' => "Cannot delete tags that have associated blogs: {$names}",
                        'error' => 'Tags have associated blogs'
                    ], 422);
                }

                $updated = BlogTag::whereIn('id', $tagIds)->delete();
                break;
        }

        return response()->json([
            'message' => "Bulk {$action} completed successfully",
            'updated_count' => $updated
        ]);
    }

    /**
     * Get blog tags for public consumption (frontend)
     */
    public function publicIndex(Request $request)
    {
        // Cache key for public blog tags
        $cacheKey = 'public_blog_tags_' . md5(serialize($request->only([
            'with_count', 'search', 'popular', 'limit'
        ])));
        
        return Cache::remember($cacheKey, 1800, function () use ($request) {
            try {
                // Optimized query with selective fields
                $query = BlogTag::select(['id', 'name', 'slug', 'description', 'color']);

                // Add blog count if requested
                if ($request->boolean('with_count') || $request->boolean('popular')) {
                    $query->withBlogCount();
                }

                // Search functionality with index optimization
                if ($request->filled('search')) {
                    $searchTerm = $request->search;
                    $query->where(function ($q) use ($searchTerm) {
                        $q->where('name', 'like', "{$searchTerm}%")
                          ->orWhere('description', 'like', "%{$searchTerm}%");
                    });
                }

                // Popular tags (most used)
                if ($request->boolean('popular')) {
                    $query->having('blogs_count', '>', 0)->orderBy('blogs_count', 'desc');
                }

                // Limit results
                $limit = $request->has('limit') ? min((int)$request->limit, 50) : null;
                if ($limit) {
                    $query->limit($limit);
                }

                // Default sorting
                if (!$request->boolean('popular')) {
                    $query->orderBy('name', 'asc');
                }

                $tags = $query->get();

                // Transform data efficiently for frontend
                $transformedTags = $tags->map(fn($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'description' => $tag->description,
                    'color' => $tag->color ?? '#6b7280',
                    'posts_count' => $tag->blogs_count ?? 0,
                    'blog_count' => $tag->blogs_count ?? 0, // Legacy support
                ]);

                return response()->json([
                    'data' => $transformedTags,
                    'success' => true
                ]);


            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Failed to fetch tags',
                    'error' => $e->getMessage(),
                    'data' => [],
                    'success' => false
                ], 500);
            }
        });
    }
}