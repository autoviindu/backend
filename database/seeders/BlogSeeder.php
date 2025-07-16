<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Blog;
use App\Models\User;
use App\Models\NewCars;
use App\Models\Category;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $cars = NewCars::all();
        $categories = Category::all();

        // Fallback categories if missing
        if ($categories->isEmpty()) {
            $categories = collect([
                Category::create(['name' => 'Car News', 'slug' => 'car-news']),
                Category::create(['name' => 'Reviews', 'slug' => 'reviews']),
                Category::create(['name' => 'Guides', 'slug' => 'guides']),
            ]);
        }

        foreach (range(1, 30) as $i) {
            $user = $users->random();
            $maybeCar = rand(0, 1) ? $cars->random() : null;

            // Randomly pick blog type
            $type = ['article', 'video', 'external'][array_rand(['article', 'video', 'external'])];

            $title = fake()->sentence(rand(5, 8));
            $slug = Str::slug($title) . '-' . $i;

            // Prepare per-type data
            $content_blocks = null;
            $external_url   = null;
            $media          = null;

            if ($type === 'article') {
                $content_blocks = json_encode([
                    [
                        "type" => "paragraph",
                        "data" => ["text" => fake()->paragraph()],
                    ],
                    [
                        "type" => "image",
                        "data" => [
                            "file" => [
                                "url" => "blog_images/img_" . rand(1, 15) . ".jpg"
                            ],
                            "caption" => "Sample image caption",
                        ]
                    ],
                    [
                        "type" => "paragraph",
                        "data" => ["text" => fake()->paragraph()],
                    ],
                ]);
                $media = json_encode([
                    'images' => [
                        "blog_images/img_" . rand(1, 15) . ".jpg"
                    ],
                    'videos' => [],
                ]);
            } elseif ($type === 'video') {
                $content_blocks = json_encode([
                    [
                        "type" => "paragraph",
                        "data" => ["text" => fake()->paragraph()],
                    ],
                    [
                        "type" => "video",
                        "data" => [
                            "url" => "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
                            "caption" => "Review video",
                        ]
                    ],
                ]);
                $media = json_encode([
                    'images' => [],
                    'videos' => [
                        "https://www.youtube.com/watch?v=dQw4w9WgXcQ"
                    ],
                ]);
            } elseif ($type === 'external') {
                $external_url = 'https://www.example.com/blog-' . $i;
                // Usually no content for external links
            }

            $blog = Blog::create([
                'user_id'        => $user->id,
                'car_id'         => $maybeCar?->id,
                'title'          => $title,
                'slug'           => $slug,
                'cover_image'    => 'blog_covers/cover_' . rand(1, 10) . '.jpg',
                'excerpt'        => fake()->sentence(10),
                'content_blocks' => $content_blocks,
                'external_url'   => $external_url,
                'media'          => $media,
                'meta'           => json_encode([
                    'seo_title' => $title,
                    'seo_description' => fake()->sentence(15),
                ]),
                'type'           => $type,
                'status'         => rand(0, 1) ? 'published' : 'draft',
            ]);

            // Attach random categories (1-3 per blog)
            $blog->categories()->sync(ids: $categories->random(rand(1, 3))->pluck('id')->toArray());
        }
    }
}