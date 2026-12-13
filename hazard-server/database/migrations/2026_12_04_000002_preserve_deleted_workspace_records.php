<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['badges', 'news_comments', 'news_reactions', 'device_tokens'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->boolean('is_deleted')->default(false));
        }

        Schema::table('badges', function (Blueprint $table) {
            $table->unsignedInteger('active_threshold')->nullable()->virtualAs('CASE WHEN is_deleted = 0 THEN threshold ELSE NULL END')->unique();
            $table->dropUnique(['threshold']);
        });

        Schema::table('device_tokens', function (Blueprint $table) {
            $table->text('token')->nullable()->change();
            $table->string('token_hash', 64)->nullable()->change();
        });

        Schema::create('municipal_setting_archives', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50);
            $table->json('value');
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at');
        });
    }

    public function down(): void
    {
        // Older readers would expose deleted records. Keep the archive available.
        foreach (['badges', 'news_comments', 'news_reactions', 'device_tokens'] as $name) {
            if (DB::table($name)->where('is_deleted', true)->exists()) {
                throw new RuntimeException('This migration cannot be rolled back after workspace records have been archived.');
            }
        }
        if (DB::table('municipal_setting_archives')->exists()) {
            throw new RuntimeException('This migration cannot be rolled back after municipal settings have been archived.');
        }

        Schema::table('device_tokens', function (Blueprint $table) {
            $table->text('token')->nullable(false)->change();
            $table->string('token_hash', 64)->nullable(false)->change();
        });

        Schema::table('badges', function (Blueprint $table) {
            $table->unique('threshold');
            $table->dropUnique(['active_threshold']);
        });
        Schema::table('badges', fn (Blueprint $table) => $table->dropColumn('active_threshold'));

        foreach (['badges', 'news_comments', 'news_reactions', 'device_tokens'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('is_deleted'));
        }
        Schema::dropIfExists('municipal_setting_archives');
    }
};
