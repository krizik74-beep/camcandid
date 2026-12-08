<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->string('mime', 100)->nullable()->after('photo_path');
            $table->timestamp('consent_at')->nullable()->after('file_size');
            $table->string('ip_address', 45)->nullable()->after('consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn(['mime', 'consent_at', 'ip_address']);
        });
    }
};
