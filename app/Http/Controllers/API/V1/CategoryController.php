<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Get all categories with pagination and search
     */
    public function index(Request $request)
    {
        try {
            $query = Category::withBlogCount();

            // Search functionality
            if ($request->has('search') && !empty($request->search)) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                      ->orWhere('description', 'like', "%{$searchTerm}%");
                });
            }

            // Filter by active status
            if ($request->has('status') && $request->status !== '') {
                $query->where('is_active', (bool) $request->status);
            }

            // Sorting
            $sortField = $request->get('sort_field', 'sort_order');
            $sortDirection = $request->get('sort_direction', 'asc');
            
            $allowedSortFields = ['name', 'created_at', 'updated_at', 'sort_order', 'blogs_count'];
            if (in_array($sortField, $allowedSortFields)) {
                if ($sortField === 'blogs_count') {
                    $query->orderBy('blogs_count', $sortDirection);
                } else {
                    $query->orderBy($sortField, $sortDirection);
                }
            }

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $categories = $query->paginate($perPage);

            // Transform the data
            $transformedCategories = $categories->getCollection()->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'color' => $category->color,
                    'icon' => $category->icon,
                    'sort_order' => $category->sort_order,
                    'is_active' => $category->is_active,
                    'blogs_count' => $category->blogs_count ?? 0,
                    'published_blogs_count' => $category->published_blogs_count ?? 0,
                    'created_at' => $category->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $category->updated_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'categories' => $transformedCategories,
                'pagination' => [
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'per_page' => $categories->perPage(),
                    'total' => $categories->total(),
                    'from' => $categories->firstItem(),
                    'to' => $categories->lastItem(),
                ]
            ]);
        } catch (\Exception $e) {
            if (str_contains($e->getMessage(), "doesn't exist")) {
                return response()->json([
                    'message' => 'Category tables not yet created. Please run migrations first.',
                    'error' => 'Database tables missing',
                    'migration_needed' => true,
                    'categories' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'per_page' => 15,
                        'total' => 0,
                        'from' => null,
                        'to' => null,
                    ]
                ], 200);
            }
            throw $e;
        }
    }

    /**
     * Get a specific category by ID
     */
    public function show($id)
    {
        $category = Category::withBlogCount()->findOrFail($id);

        return response()->json([
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'color' => $category->color,
                'icon' => $category->icon,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'blogs_count' => $category->blogs_count ?? 0,
                'published_blogs_count' => $category->published_blogs_count ?? 0,
                'created_at' => $category->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $category->updated_at->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    /**
     * Create a new category
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:categories,name',
            'slug' => 'nullable|string|max:255|unique:categories,slug',
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:7|regex:/^#[a-fA-F0-9]{6}$/',
            'icon' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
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

        // Set default values
        $data['is_active'] = $data['is_active'] ?? true;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $category = Category::create($data);

        return response()->json([
            'message' => 'Category created successfully',
            'category' => $category
        ], 201);
    }

    /**
     * Update an existing category
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id,
            'slug' => 'nullable|string|max:255|unique:categories,slug,' . $category->id,
            'description' => 'nullable|string|max:1000',
            'color' => 'nullable|string|max:7|regex:/^#[a-fA-F0-9]{6}$/',
            'icon' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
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

        $category->update($data);

        return response()->json([
            'message' => 'Category updated successfully',
            'category' => $category->fresh()
        ]);
    }

    /**
     * Delete a category
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        // Check if category has blogs
        $blogCount = $category->blogs()->count();
        if ($blogCount > 0) {
            return response()->json([
                'message' => "Cannot delete category. It has {$blogCount} associated blog posts.",
                'error' => 'Category has associated blogs'
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully'
        ]);
    }

    /**
     * Bulk operations for categories
     */
    public function bulkAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete,activate,deactivate',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'exists:categories,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $categoryIds = $request->category_ids;
        $action = $request->action;
        $updated = 0;

        switch ($action) {
            case 'delete':
                // Check if any categories have blogs
                $categoriesWithBlogs = Category::whereIn('id', $categoryIds)
                    ->withCount('blogs')
                    ->having('blogs_count', '>', 0)
                    ->get();

                if ($categoriesWithBlogs->count() > 0) {
                    $names = $categoriesWithBlogs->pluck('name')->join(', ');
                    return response()->json([
                        'message' => "Cannot delete categories that have associated blogs: {$names}",
                        'error' => 'Categories have associated blogs'
                    ], 422);
                }

                $updated = Category::whereIn('id', $categoryIds)->delete();
                break;

            case 'activate':
                $updated = Category::whereIn('id', $categoryIds)->update(['is_active' => true]);
                break;

            case 'deactivate':
                $updated = Category::whereIn('id', $categoryIds)->update(['is_active' => false]);
                break;
        }

        return response()->json([
            'message' => "Bulk {$action} completed successfully",
            'updated_count' => $updated
        ]);
    }

    /**
     * Reorder categories
     */
    public function reorder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'categories' => 'required|array',
            'categories.*.id' => 'required|exists:categories,id',
            'categories.*.sort_order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->categories as $categoryData) {
            Category::where('id', $categoryData['id'])
                ->update(['sort_order' => $categoryData['sort_order']]);
        }

        return response()->json([
            'message' => 'Categories reordered successfully'
        ]);
    }

    /**
     * Get active categories for public consumption (frontend)
     */
    public function publicIndex(Request $request)
    {
        try {
            $query = Category::where('is_active', true);

            // Add blog count if requested
            if ($request->has('with_count') && ($request->with_count === '1' || $request->with_count === 'true')) {
                $query->withBlogCount();
            }

            // Search functionality
            if ($request->has('search') && !empty($request->search)) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                      ->orWhere('description', 'like', "%{$searchTerm}%");
                });
            }

            // Filter by type if needed (blog, news, etc.)
            if ($request->has('type') && !empty($request->type) && $request->type !== 'all') {
                $query->whereHas('blogs', function ($q) use ($request) {
                    $q->where('type', $request->type)->where('status', 'published');
                });
            }

            // Sorting
            $sortBy = $request->get('sort', 'name');
            $order = $request->get('order', 'asc');
            
            switch ($sortBy) {
                case 'created_at':
                    $query->orderBy('created_at', $order);
                    break;
                case 'post_count':
                    $query->orderBy('blogs_count', $order);
                    break;
                case 'name':
                default:
                    $query->orderBy('sort_order', 'asc')->orderBy('name', $order);
                    break;
            }

            $categories = $query->get();

            // Transform data for frontend
            $transformedCategories = $categories->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'color' => $category->color ?? '#116338',
                    'icon' => $category->icon,
                    'posts_count' => $category->blogs_count ?? 0,
                    'blog_count' => $category->blogs_count ?? 0, // Legacy support
                ];
            });

            return response()->json([
                'data' => $transformedCategories,
                'success' => true
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch categories',
                'error' => $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }
}