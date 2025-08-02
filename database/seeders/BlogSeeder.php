<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Blog;
use App\Models\Category;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create some categories if they don't exist
        $categories = [
            ['name' => 'Electric Vehicles', 'color' => '#22c55e'],
            ['name' => 'Car Reviews', 'color' => '#3b82f6'],
            ['name' => 'Industry News', 'color' => '#f59e0b'],
            ['name' => 'Buying Guide', 'color' => '#ef4444'],
            ['name' => 'Technology', 'color' => '#8b5cf6'],
        ];

        foreach ($categories as $categoryData) {
            Category::firstOrCreate(
                ['name' => $categoryData['name']],
                [
                    'slug' => Str::slug($categoryData['name']),
                    'color' => $categoryData['color'],
                    'is_active' => true,
                    'sort_order' => 0
                ]
            );
        }

        // Create some blog tags if they don't exist
        $tags = [
            ['name' => 'Tesla', 'color' => '#dc2626'],
            ['name' => 'Hybrid', 'color' => '#059669'],
            ['name' => 'Safety', 'color' => '#0891b2'],
            ['name' => 'Performance', 'color' => '#7c3aed'],
            ['name' => 'Luxury', 'color' => '#be185d'],
            ['name' => 'Budget', 'color' => '#ea580c'],
        ];

        foreach ($tags as $tagData) {
            BlogTag::firstOrCreate(
                ['name' => $tagData['name']],
                [
                    'slug' => Str::slug($tagData['name']),
                    'color' => $tagData['color']
                ]
            );
        }

        // Get first user or create one for testing
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'username' => 'admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]);
        }

        // Create sample blog posts if none exist
        if (Blog::count() === 0) {
            $sampleBlogs = [
                [
                    'title' => 'The Future of Electric Vehicles in 2025',
                    'excerpt' => 'Exploring the latest trends and innovations in electric vehicle technology that will shape the automotive industry.',
                    'content_blocks' => [
                        'blocks' => [
                            [
                                'type' => 'header',
                                'data' => ['text' => 'Electric Revolution', 'level' => 2]
                            ],
                            [
                                'type' => 'paragraph',
                                'data' => ['text' => 'The electric vehicle market is experiencing unprecedented growth, with new technologies and models being introduced regularly. This transformation is not just about replacing gasoline engines with electric motors; it\'s about reimagining the entire driving experience.']
                            ],
                            [
                                'type' => 'list',
                                'data' => [
                                    'style' => 'unordered',
                                    'items' => [
                                        'Improved battery technology with longer range',
                                        'Faster charging infrastructure',
                                        'Advanced autonomous driving features',
                                        'Sustainable manufacturing processes'
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'type' => 'article',
                    'status' => 'published',
                    'published_at' => now(),
                    'featured' => true,
                    'seo_title' => 'Future of Electric Vehicles 2025 - Complete Guide',
                    'seo_description' => 'Discover the latest trends in electric vehicles for 2025. Learn about battery technology, charging infrastructure, and what to expect from the EV market.',
                    'seo_keywords' => 'electric vehicles, EV technology, 2025 cars, battery technology, sustainable transport',
                ],
                [
                    'title' => 'Top 5 Safety Features to Look for in Modern Cars',
                    'excerpt' => 'A comprehensive guide to the most important safety features that can protect you and your family on the road.',
                    'content_blocks' => [
                        'blocks' => [
                            [
                                'type' => 'paragraph',
                                'data' => ['text' => 'Modern vehicles come equipped with advanced safety features that were unimaginable just a decade ago. Here are the top safety features you should prioritize when shopping for a new car.']
                            ],
                            [
                                'type' => 'header',
                                'data' => ['text' => '1. Automatic Emergency Braking', 'level' => 3]
                            ],
                            [
                                'type' => 'paragraph',
                                'data' => ['text' => 'This system can detect imminent collisions and automatically apply the brakes if the driver doesn\'t respond in time.']
                            ]
                        ]
                    ],
                    'type' => 'guide',
                    'status' => 'published',
                    'published_at' => now()->subDays(3),
                    'featured' => false,
                    'seo_title' => 'Top 5 Car Safety Features 2025 - Buyer\'s Guide',
                    'seo_description' => 'Learn about the most important safety features in modern cars. Our guide covers emergency braking, lane assist, and more.',
                    'seo_keywords' => 'car safety, safety features, automatic braking, lane assist, collision avoidance',
                ]
            ];

            foreach ($sampleBlogs as $index => $blogData) {
                $blog = Blog::create([
                    'user_id' => $user->id,
                    'title' => $blogData['title'],
                    'slug' => Str::slug($blogData['title']),
                    'excerpt' => $blogData['excerpt'],
                    'content_blocks' => $blogData['content_blocks'],
                    'type' => $blogData['type'],
                    'status' => $blogData['status'],
                    'published_at' => $blogData['published_at'],
                    'featured' => $blogData['featured'],
                    'seo_title' => $blogData['seo_title'],
                    'seo_description' => $blogData['seo_description'],
                    'seo_keywords' => $blogData['seo_keywords'],
                    'reading_time' => 5, // 5 minutes
                    'view_count' => rand(100, 1000),
                ]);

                // Attach some categories and tags
                $categoryIds = Category::inRandomOrder()->limit(2)->pluck('id');
                $tagIds = BlogTag::inRandomOrder()->limit(3)->pluck('id');
                
                $blog->categories()->attach($categoryIds);
                $blog->tags()->attach($tagIds);
            }
        }
    }
}