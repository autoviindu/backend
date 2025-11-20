<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts_accessories_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->onDelete('cascade');
            $table->enum('request_for', ['parts', 'accessories', 'both']);
            $table->enum('item_type', ['oem', 'aftermarket', 'reconditioned']);
            $table->string('item_name');
            $table->string('part_code')->nullable();
            $table->integer('quantity');
            $table->boolean('installation_required')->default(false);
            $table->enum('delivery_method', ['home', 'pickup']);
            $table->string('vehicle_photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts_accessories_requests');
    }
};
