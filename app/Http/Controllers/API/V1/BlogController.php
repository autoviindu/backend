<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Blog;

class BlogController extends Controller
{
    // In your BlogController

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
        'cover_image' => $blog->cover_image,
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
}
