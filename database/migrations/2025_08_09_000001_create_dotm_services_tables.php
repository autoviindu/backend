<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Service Categories
        Schema::create('dotm_service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 50)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['is_active', 'sort_order']);
        });

        // Individual Services
        Schema::create('dotm_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('dotm_service_categories')->onDelete('cascade');
            $table->string('name', 200);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->text('detailed_description')->nullable();
            $table->json('required_documents')->nullable(); // Array of required document types
            $table->integer('processing_time_days')->default(7);
            $table->decimal('government_fee', 10, 2)->default(0.00);
            $table->decimal('service_fee', 10, 2)->default(0.00);
            $table->decimal('total_estimated_cost', 10, 2)->default(0.00);
            $table->text('prerequisites')->nullable();
            $table->text('important_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('popularity_score')->default(0);
            $table->enum('difficulty_level', ['easy', 'medium', 'hard'])->default('medium');
            $table->boolean('requires_physical_visit')->default(false);
            $table->boolean('can_be_expedited')->default(false);
            $table->integer('sort_order')->default(0);
            $table->json('meta_data')->nullable();
            $table->timestamps();
            
            $table->index(['category_id', 'is_active']);
            $table->index(['slug']);
            $table->index(['popularity_score']);
        });

        // Service Requests - Integrates with existing users table
        Schema::create('dotm_service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 20)->unique(); // DSR-2025-000001
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Links to existing users
            $table->foreignId('service_id')->constrained('dotm_services')->onDelete('cascade');
            $table->enum('status', ['draft', 'submitted', 'under_review', 'documents_required', 'in_progress', 'completed', 'cancelled', 'on_hold'])->default('draft');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            
            // Customer Information
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20);
            $table->string('customer_email', 100);
            $table->text('customer_address');
            $table->string('customer_citizenship', 20);
            
            // Service Specific Data
            $table->json('service_data')->nullable(); // Vehicle info, license info, etc.
            $table->json('submitted_documents')->nullable(); // Array of document details
            $table->text('additional_requirements')->nullable();
            $table->text('customer_notes')->nullable();
            
            // Processing Information
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->onDelete('set null');
            $table->date('estimated_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->string('dotm_office_location', 100)->nullable();
            $table->string('dotm_application_number', 50)->nullable();
            $table->string('dotm_tracking_number', 50)->nullable();
            
            // Financial Information
            $table->decimal('estimated_cost', 10, 2)->default(0.00);
            $table->decimal('final_cost', 10, 2)->default(0.00);
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'refunded'])->default('pending');
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_reference', 100)->nullable();
            
            // Timestamps
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('started_processing_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['request_number']);
            $table->index(['user_id', 'status']);
            $table->index(['status', 'priority']);
            $table->index(['assigned_staff_id']);
            $table->index(['created_at']);
        });

        // Request Status History
        Schema::create('dotm_request_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('dotm_service_requests')->onDelete('cascade');
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50);
            $table->foreignId('changed_by')->constrained('users')->onDelete('cascade');
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['request_id', 'created_at']);
        });

        // Documents Management
        Schema::create('dotm_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('dotm_service_requests')->onDelete('cascade');
            $table->string('document_type', 100); // 'citizenship', 'bluebook', 'license', etc.
            $table->string('original_filename', 255);
            $table->string('stored_filename', 255);
            $table->string('file_path', 500);
            $table->bigInteger('file_size');
            $table->string('mime_type', 100);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->timestamps();
            
            $table->index(['request_id', 'document_type']);
            $table->index(['is_verified']);
        });

        // Messages/Communication
        Schema::create('dotm_request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('dotm_service_requests')->onDelete('cascade');
            $table->enum('sender_type', ['customer', 'staff', 'system']);
            $table->foreignId('sender_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->text('message');
            $table->enum('message_type', ['note', 'status_update', 'document_request', 'query', 'response'])->default('note');
            $table->boolean('is_visible_to_customer')->default(true);
            $table->json('attachments')->nullable(); // Array of attached files
            $table->timestamps();
            
            $table->index(['request_id', 'created_at']);
            $table->index(['sender_type', 'sender_id']);
        });

        // Payments Tracking
        Schema::create('dotm_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('dotm_service_requests')->onDelete('cascade');
            $table->enum('payment_type', ['service_fee', 'government_fee', 'expedite_fee', 'additional_fee']);
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('NPR');
            $table->enum('payment_method', ['cash', 'bank_transfer', 'esewa', 'khalti', 'ime_pay', 'card']);
            $table->string('payment_reference', 100)->nullable();
            $table->json('payment_gateway_response')->nullable();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            
            $table->index(['request_id', 'status']);
            $table->index(['payment_method', 'status']);
        });

        // Notifications - Extends your existing notification system
        Schema::create('dotm_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('request_id')->nullable()->constrained('dotm_service_requests')->onDelete('cascade');
            $table->enum('type', ['status_update', 'document_required', 'payment_due', 'completed', 'reminder']);
            $table->string('title', 200);
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->boolean('sent_via_email')->default(false);
            $table->boolean('sent_via_sms')->default(false);
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamp('sms_sent_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'is_read']);
            $table->index(['request_id']);
            $table->index(['type', 'created_at']);
        });

        // Staff Roles for DOTM
        Schema::create('dotm_staff_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->json('permissions')->nullable(); // Array of permission strings
            $table->boolean('can_assign_requests')->default(false);
            $table->boolean('can_approve_payments')->default(false);
            $table->boolean('can_modify_services')->default(false);
            $table->integer('max_concurrent_requests')->default(10);
            $table->json('service_category_access')->nullable(); // Array of accessible category IDs
            $table->timestamps();
        });

        // Staff Assignments
        Schema::create('dotm_staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('role_id')->constrained('dotm_staff_roles')->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'role_id']);
            $table->index(['is_active']);
        });

        // System Settings for DOTM
        Schema::create('dotm_system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->enum('setting_type', ['string', 'number', 'boolean', 'json'])->default('string');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false); // Can be accessed by frontend
            $table->string('category', 50)->default('general');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['category']);
            $table->index(['is_public']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dotm_system_settings');
        Schema::dropIfExists('dotm_staff_assignments');
        Schema::dropIfExists('dotm_staff_roles');
        Schema::dropIfExists('dotm_notifications');
        Schema::dropIfExists('dotm_payments');
        Schema::dropIfExists('dotm_request_messages');
        Schema::dropIfExists('dotm_documents');
        Schema::dropIfExists('dotm_request_status_history');
        Schema::dropIfExists('dotm_service_requests');
        Schema::dropIfExists('dotm_services');
        Schema::dropIfExists('dotm_service_categories');
    }
};