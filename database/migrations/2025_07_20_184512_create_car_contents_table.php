<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCarContentsTable extends Migration
{
    public function up()
    {
        Schema::create('car_contents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id');
            $table->string('type'); // 'rich_text' or 'video'
            $table->string('title')->nullable();
            $table->json('content')->nullable(); // For editor.js JSON
            $table->string('video_url')->nullable(); // For video block
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->foreign('car_id')->references('id')->on('new_cars')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('car_contents');
    }
}
