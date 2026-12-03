<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_status_history', function (Blueprint $table) {
            $table->string('public_note', 500)->nullable();
        });
        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->boolean('map_photo_allowed')->default(false);
            $table->foreignUuid('map_photo_id')->nullable()->constrained('hazard_photos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('map_photo_id');
            $table->dropColumn('map_photo_allowed');
        });
        Schema::table('report_status_history', function (Blueprint $table) {
            $table->dropColumn('public_note');
        });
    }
};
