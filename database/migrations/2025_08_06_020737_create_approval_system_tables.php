<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Comprehensive Approval System for New Cars, Used Cars, and Blog Posts
     */
    public function up(): void
    {
        // === Approval Requests Table ===
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            
            // === Polymorphic relationship to any approvable model ===
            $table->string('approvable_type'); // App\Models\NewCars, App\Models\UsedCars, App\Models\Blog
            $table->unsignedBigInteger('approvable_id');
            $table->index(['approvable_type', 'approvable_id']);
            
            // === Request Information ===
            $table->foreignId('submitted_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('submitted_at');
            $table->text('submission_notes')->nullable();
            $table->json('submission_data')->nullable(); // Original data for comparison
            
            // === Approval Status ===
            $table->enum('status', ['pending', 'approved', 'rejected', 'revision_requested'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('revision_requirements')->nullable(); // What needs to be changed
            
            // === Priority and Category ===
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->string('category')->nullable(); // e.g., 'content_update', 'new_listing', 'price_change'
            $table->json('changes_summary')->nullable(); // Summary of what changed
            
            // === Metadata ===
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable(); // Additional context
            
            $table->timestamps();
            
            // === Indexes for performance ===
            $table->index(['status', 'created_at']);
            $table->index(['submitted_by', 'status']);
            $table->index(['reviewed_by', 'status']);
            $table->index(['priority', 'status']);
            $table->index('submitted_at');
            $table->index('reviewed_at');
        });

        // === Approval Workflow Rules ===
        Schema::create('approval_workflow_rules', function (Blueprint $table) {
            $table->id();
            
            // === Rule Configuration ===
            $table->string('model_type'); // App\Models\NewCars, etc.
            $table->string('rule_name');
            $table->text('description')->nullable();
            
            // === Conditions ===
            $table->json('conditions'); // When this rule applies
            $table->json('required_approvers'); // Which roles can approve
            $table->integer('approvers_count')->default(1); // How many approvals needed
            
            // === Rule Settings ===
            $table->boolean('auto_approve_on_conditions')->default(false);
            $table->json('auto_approve_conditions')->nullable();
            $table->integer('escalation_hours')->nullable(); // Auto-escalate after X hours
            $table->json('escalation_roles')->nullable();
            
            // === Status ===
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            
            $table->timestamps();
            
            $table->index(['model_type', 'is_active']);
            $table->index('sort_order');
        });

        // === Approval History/Audit Trail ===
        Schema::create('approval_history', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('approval_request_id')->constrained('approval_requests')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            // === Action Information ===
            $table->enum('action', ['submitted', 'approved', 'rejected', 'revision_requested', 'resubmitted', 'escalated', 'auto_approved']);
            $table->text('notes')->nullable();
            $table->json('data_before')->nullable(); // State before action
            $table->json('data_after')->nullable(); // State after action
            
            // === Metadata ===
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            
            $table->timestamps();
            
            $table->index(['approval_request_id', 'created_at']);
            $table->index(['user_id', 'action']);
            $table->index('created_at');
        });

        // === Approval Comments/Discussion ===
        Schema::create('approval_comments', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('approval_request_id')->constrained('approval_requests')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            // === Comment Data ===
            $table->text('comment');
            $table->json('attachments')->nullable(); // File attachments if needed
            $table->boolean('is_internal')->default(false); // Internal admin comments vs public
            
            // === Metadata ===
            $table->string('ip_address')->nullable();
            $table->timestamps();
            
            $table->index(['approval_request_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        // === Approval Notifications ===
        Schema::create('approval_notifications', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('approval_request_id')->constrained('approval_requests')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            // === Notification Data ===
            $table->enum('type', ['submitted', 'approved', 'rejected', 'revision_requested', 'escalated', 'reminder']);
            $table->string('title');
            $table->text('message');
            $table->json('data')->nullable(); // Additional notification data
            
            // === Status ===
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            
            // === Delivery Methods ===
            $table->boolean('email_sent')->default(false);
            $table->boolean('push_sent')->default(false);
            $table->boolean('sms_sent')->default(false);
            
            $table->timestamps();
            
            $table->index(['user_id', 'is_read', 'created_at']);
            $table->index(['approval_request_id', 'type']);
            $table->index('sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_notifications');
        Schema::dropIfExists('approval_comments');
        Schema::dropIfExists('approval_history');
        Schema::dropIfExists('approval_workflow_rules');
        Schema::dropIfExists('approval_requests');
    }
};
