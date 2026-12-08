<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('event_id', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_name');
            $table->string('photo_path')->nullable();
            $table->text('photo_url');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('caption')->nullable();
            $table->string('filter', 32)->default('kodak90s');
            $table->string('frame_style', 32)->default('polaroid');
            $table->unsignedInteger('likes')->default(0);
            $table->timestamps();

            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
