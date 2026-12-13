<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch 8 — teacher dashboard.
 * teachers.user_id already exists (Batch 2) linking a public teacher
 * profile to a login account (role=teacher). This adds the admin-set
 * revenue-share percentage, public social links the teacher can edit,
 * and ownership columns on study materials so teachers manage only
 * their own materials (optionally tied to one of their courses).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            // Null = revenue share not configured by the academy.
            $table->decimal('revenue_share_percent', 5, 2)->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('website_url')->nullable();
        });

        Schema::table('study_materials', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropConstrainedForeignId('teacher_id');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn([
                'revenue_share_percent', 'facebook_url', 'youtube_url',
                'linkedin_url', 'website_url',
            ]);
        });
    }
};
