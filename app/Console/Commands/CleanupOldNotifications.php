<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CleanupOldNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:cleanup 
        {--read-days=1 : Number of days after which READ notifications should be deleted}
        {--unread-days=7 : Number of days after which UNREAD notifications should be deleted}
        {--admin-days=2 : Number of days after which admin notifications should be deleted}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up notifications with different retention periods for read/unread and admin notifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $readDays = $this->option('read-days');
        $unreadDays = $this->option('unread-days');
        $adminDays = $this->option('admin-days');

        $this->info("Starting notification cleanup...");
        $this->info("Read notifications: {$readDays} day(s) retention");
        $this->info("Unread notifications: {$unreadDays} day(s) retention");
        $this->info("Admin notifications: {$adminDays} day(s) retention");
        
        $totalDeleted = 0;

        // 1. Clean up READ notifications older than specified days
        $readCutoffDate = Carbon::now()->subDays($readDays);
        $readDeleted = DB::table('user_notifications')
            ->where('created_at', '<', $readCutoffDate)
            ->where('is_read', true)
            ->delete();

        if ($readDeleted > 0) {
            $this->info("✓ Deleted {$readDeleted} read notification(s) older than {$readDays} day(s)");
            $totalDeleted += $readDeleted;
        }

        // 2. Clean up UNREAD notifications older than specified days (longer retention)
        $unreadCutoffDate = Carbon::now()->subDays($unreadDays);
        $unreadDeleted = DB::table('user_notifications')
            ->where('created_at', '<', $unreadCutoffDate)
            ->where('is_read', false)
            ->delete();

        if ($unreadDeleted > 0) {
            $this->info("✓ Deleted {$unreadDeleted} unread notification(s) older than {$unreadDays} day(s)");
            $totalDeleted += $unreadDeleted;
        }

        // 3. Special handling for admin notifications (new_request type) - longer retention
        $adminCutoffDate = Carbon::now()->subDays($adminDays);
        $adminDeleted = DB::table('user_notifications')
            ->where('created_at', '<', $adminCutoffDate)
            ->where('type', 'new_request')  // Admin notifications
            ->delete();

        if ($adminDeleted > 0) {
            $this->info("✓ Deleted {$adminDeleted} admin notification(s) older than {$adminDays} day(s)");
            $totalDeleted += $adminDeleted;
        }

        if ($totalDeleted === 0) {
            $this->info('No old notifications found to clean up.');
        } else {
            $this->info("Total deleted: {$totalDeleted} notification(s)");
        }

        // Log the cleanup activity
        \Log::info("Notification cleanup completed", [
            'read_deleted' => $readDeleted,
            'unread_deleted' => $unreadDeleted,
            'admin_deleted' => $adminDeleted,
            'total_deleted' => $totalDeleted,
            'read_cutoff' => $readCutoffDate->toDateTimeString(),
            'unread_cutoff' => $unreadCutoffDate->toDateTimeString(),
            'admin_cutoff' => $adminCutoffDate->toDateTimeString(),
        ]);

        return 0;
    }
}
