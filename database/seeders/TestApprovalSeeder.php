<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\NewCars;
use App\Models\UsedCars;
use App\Models\Blog;
use App\Models\ApprovalRequest;
use Carbon\Carbon;

class TestApprovalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create test users
        $admin = User::firstOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
                'role' => 'admin'
            ]
        );

        $moderator = User::firstOrCreate(
            ['email' => 'moderator@test.com'],
            [
                'name' => 'Moderator User',
                'password' => bcrypt('password'),
                'role' => 'moderator'
            ]
        );

        // Create some test NewCars if they don't exist
        $newCar = NewCars::first();
        if (!$newCar) {
            $newCar = NewCars::create([
                'brand' => 'Toyota',
                'model' => 'Camry',
                'year' => 2024,
                'price' => 35000,
                'category' => 'Sedan',
                'transmission' => 'Automatic',
                'fuel_type' => 'Petrol',
                'is_active' => true,
                'is_featured' => false,
            ]);
        }

        // Create some test UsedCars if they don't exist
        $usedCar = UsedCars::first();
        if (!$usedCar) {
            $usedCar = UsedCars::create([
                'brand' => 'Honda',
                'model' => 'Civic',
                'year' => 2022,
                'price' => 25000,
                'mileage' => 15000,
                'status' => 'available',
                'province' => 'Western',
                'created_by' => $moderator->id,
            ]);
        }

        // Create some test Blog posts if they don't exist
        $blog = Blog::first();
        if (!$blog) {
            $blog = Blog::create([
                'title' => 'Test Blog Post',
                'slug' => 'test-blog-post',
                'content' => 'This is a test blog post for the approval system.',
                'status' => 'draft',
                'author_id' => $moderator->id,
            ]);
        }

        // Create test approval requests
        $approvalRequests = [
            [
                'approvable_type' => NewCars::class,
                'approvable_id' => $newCar->id,
                'submitted_by' => $moderator->id,
                'status' => 'pending',
                'priority' => 'high',
                'category' => 'content',
                'submission_notes' => 'New car listing needs approval',
                'submitted_at' => Carbon::now()->subHours(2),
            ],
            [
                'approvable_type' => UsedCars::class,
                'approvable_id' => $usedCar->id,
                'submitted_by' => $moderator->id,
                'status' => 'pending',
                'priority' => 'normal',
                'category' => 'content',
                'submission_notes' => 'Used car listing for approval',
                'submitted_at' => Carbon::now()->subHours(5),
            ],
            [
                'approvable_type' => Blog::class,
                'approvable_id' => $blog->id,
                'submitted_by' => $moderator->id,
                'status' => 'approved',
                'priority' => 'normal',
                'category' => 'content',
                'submission_notes' => 'Blog post ready for publication',
                'reviewed_by' => $admin->id,
                'review_notes' => 'Approved - good quality content',
                'submitted_at' => Carbon::now()->subDays(1),
                'reviewed_at' => Carbon::now()->subHours(12),
            ],
            [
                'approvable_type' => Blog::class,
                'approvable_id' => $blog->id,
                'submitted_by' => $moderator->id,
                'status' => 'rejected',
                'priority' => 'low',
                'category' => 'content',
                'submission_notes' => 'Draft blog post',
                'reviewed_by' => $admin->id,
                'rejection_reason' => 'Content needs improvement',
                'submitted_at' => Carbon::now()->subDays(3),
                'reviewed_at' => Carbon::now()->subDays(2),
            ],
            [
                'approvable_type' => UsedCars::class,
                'approvable_id' => $usedCar->id,
                'submitted_by' => $moderator->id,
                'status' => 'revision_requested',
                'priority' => 'normal',
                'category' => 'content',
                'submission_notes' => 'Used car needs review',
                'reviewed_by' => $admin->id,
                'review_notes' => 'Please add more images and update description',
                'revision_requirements' => ['More images needed', 'Update description'],
                'submitted_at' => Carbon::now()->subDays(2),
                'reviewed_at' => Carbon::now()->subDay(),
            ],
        ];

        foreach ($approvalRequests as $requestData) {
            ApprovalRequest::firstOrCreate([
                'approvable_type' => $requestData['approvable_type'],
                'approvable_id' => $requestData['approvable_id'],
                'submitted_by' => $requestData['submitted_by'],
                'status' => $requestData['status'],
            ], $requestData);
        }

        $this->command->info('Test approval requests created successfully!');
        $this->command->info('Admin user: admin@test.com (password: password)');
        $this->command->info('Moderator user: moderator@test.com (password: password)');
    }
}