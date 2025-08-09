<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ApprovalSystemSeeder extends Seeder
{
    /**
     * Run the approval system database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();

        try {
            // Create roles if they don't exist
            $this->createRoles();
            
            // Create sample users for testing
            $this->createSampleUsers();

            DB::commit();
            
            $this->command->info('✅ Approval system seeded successfully!');
            $this->command->info('Sample users created:');
            $this->command->info('- Admin: admin@siddhii.com (password: admin123)');
            $this->command->info('- Super Admin: superadmin@siddhii.com (password: super123)');
            $this->command->info('- Moderator: moderator@siddhii.com (password: mod123)');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('❌ Error seeding approval system: ' . $e->getMessage());
            throw $e;
        }
    }

    private function createRoles(): void
    {
        $roles = [
            [
                'role' => 'super_admin',
                'abilities' => ['*'], // All permissions
            ],
            [
                'role' => 'admin',
                'abilities' => [
                    'view_approvals',
                    'approve_content',
                    'reject_content',
                    'request_revisions',
                    'manage_users',
                    'view_analytics',
                    'manage_cars',
                    'manage_blogs',
                    'manage_categories',
                    'manage_brands',
                ]
            ],
            [
                'role' => 'moderator',
                'abilities' => [
                    'create_content',
                    'edit_own_content',
                    'view_own_requests',
                    'submit_for_approval',
                    'comment_on_approvals',
                ]
            ],
            [
                'role' => 'user',
                'abilities' => [
                    'view_public_content',
                    'submit_test_drive_requests',
                    'view_own_profile',
                ]
            ]
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(
                ['role' => $roleData['role']],
                ['abilities' => $roleData['abilities']]
            );
            
            $this->command->info("✓ Role '{$roleData['role']}' created/updated");
        }
    }

    private function createSampleUsers(): void
    {
        $users = [
            [
                'name' => 'Super Administrator',
                'email' => 'superadmin@siddhii.com',
                'username' => 'superadmin',
                'password' => Hash::make('super123'),
                'email_verified_at' => now(),
                'target_role' => 'super_admin'
            ],
            [
                'name' => 'Administrator',
                'email' => 'admin@siddhii.com',
                'username' => 'admin',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'target_role' => 'admin'
            ],
            [
                'name' => 'Content Moderator',
                'email' => 'moderator@siddhii.com',
                'username' => 'moderator',
                'password' => Hash::make('mod123'),
                'email_verified_at' => now(),
                'target_role' => 'moderator'
            ],
        ];

        foreach ($users as $userData) {
            // Skip if user already exists by email or username
            if (User::where('email', $userData['email'])->exists() || 
                User::where('username', $userData['username'])->exists()) {
                $this->command->info("⚠ User '{$userData['email']}' or username '{$userData['username']}' already exists, skipping");
                continue;
            }

            $targetRole = $userData['target_role'];
            unset($userData['target_role']); // Remove from user data

            $user = User::create($userData);
            
            // Attach role using the roles relationship
            $role = Role::where('role', $targetRole)->first();
            if ($role) {
                $user->roles()->attach($role->id);
                $this->command->info("✓ User '{$userData['email']}' created with role '{$targetRole}'");
            }
        }
    }
}