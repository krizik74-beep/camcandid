<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('title');
            $table->string('hosts');
            $table->string('date');
            $table->string('venue')->nullable();
            $table->text('description')->nullable();
            $table->string('hashtag')->nullable();
            $table->integer('max_photos_per_guest')->default(10);
            $table->boolean('allow_gallery_upload')->default(true);
            $table->string('default_frame_style', 32)->default('polaroid');
            $table->string('frame_caption')->nullable();
            $table->string('passcode')->nullable();
            $table->string('cover_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
