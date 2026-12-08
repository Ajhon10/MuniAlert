<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('assigned_barangay')->nullable();
            $table->index(['role', 'assigned_barangay', 'is_active']);
        });

        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->foreignId('field_checked_by')->nullable()->constrained('users');
            $table->timestamp('field_checked_at')->nullable();
            $table->string('field_check_result', 20)->nullable();
            $table->text('field_check_note')->nullable();
            $table->text('urgent_review_reason')->nullable();
            $table->foreignId('assigned_responder_id')->nullable()->constrained('users');
            $table->index(['barangay', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('hazard_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_responder_id');
            $table->dropConstrainedForeignId('field_checked_by');
            $table->dropIndex(['barangay', 'created_at']);
            $table->dropColumn(['field_checked_at', 'field_check_result', 'field_check_note', 'urgent_review_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'assigned_barangay', 'is_active']);
            $table->dropColumn('assigned_barangay');
        });
    }
};
