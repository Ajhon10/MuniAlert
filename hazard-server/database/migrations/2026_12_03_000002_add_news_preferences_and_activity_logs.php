<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->boolean('show_reporter_name')->default(false);
            $table->boolean('news_photos_allowed')->default(false);
            $table->json('news_photo_ids')->nullable();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 20);
            $table->string('action', 120);
            $table->string('report_reference', 40)->nullable();
            $table->timestamp('created_at');
            $table->index(['actor_role', 'id']);
            $table->index(['action', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->dropColumn(['show_reporter_name', 'news_photos_allowed', 'news_photo_ids']);
        });
    }
};
