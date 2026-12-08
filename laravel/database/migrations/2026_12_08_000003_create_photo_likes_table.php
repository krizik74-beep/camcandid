<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_likes', function (Blueprint $table) {
            $table->id();
            $table->string('photo_id', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('guest_identifier', 80)->nullable()->index();
            $table->timestamps();

            $table->foreign('photo_id')->references('id')->on('photos')->cascadeOnDelete();
            $table->unique(['photo_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_likes');
    }
};
