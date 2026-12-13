<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot (owner decision, 2026-12-13): the academy serves Bachelor/Master
 * students only, so the Class 1-12 / +2 school structure is removed.
 *
 * Data model after this migration:
 *   academic_levels  -> degree levels (Bachelor, Master)
 *   streams          -> programs (BBA/BBM/BIM/BBS under Bachelor,
 *                       MBA/MBS under Master) via new academic_level_id
 *   school_classes   -> semesters (Bachelor 1st-8th, Master 1st-4th)
 *   class_subject    -> semester_subject
 *   stream_subject   -> program_subject
 *   courses.stream_id (single) -> course_program pivot (a course may
 *                       serve several programs, e.g. BBA/BBM/BIM)
 *   *.school_class_id -> *.semester_id
 *   enquiries/testimonials.class_label -> program_label
 *                       (+ enquiries.semester_label)
 *
 * Table/column renames keep existing rows and foreign keys intact on
 * both MySQL 8 and SQLite. Content cleanup (removing the old school
 * levels/subjects and seeding Bachelor/Master data) is done by
 * DemoContentSeeder, which is idempotent on fresh and existing DBs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Degree levels: class_range no longer describes a school range.
        Schema::table('academic_levels', function (Blueprint $table) {
            $table->renameColumn('class_range', 'range_label');
        });

        // Streams become programs, each belonging to a degree level.
        Schema::rename('streams', 'programs');
        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('academic_level_id')->nullable()->after('id')
                ->constrained()->nullOnDelete();
        });

        Schema::rename('stream_subject', 'program_subject');
        Schema::table('program_subject', function (Blueprint $table) {
            $table->renameColumn('stream_id', 'program_id');
        });

        // School classes become semesters. Semester numbers repeat across
        // degree levels (Bachelor 1st-8th, Master 1st-4th), so the old
        // unique index on the number is dropped; slug stays unique.
        // Guarded: after a rollback the unique index is not restored
        // (semester numbers legitimately repeat across degree levels).
        $indexNames = collect(Schema::getIndexes('school_classes'))->pluck('name');
        if ($indexNames->contains('school_classes_class_number_unique')) {
            Schema::table('school_classes', function (Blueprint $table) {
                $table->dropUnique(['class_number']);
            });
        }
        Schema::rename('school_classes', 'semesters');
        Schema::table('semesters', function (Blueprint $table) {
            $table->renameColumn('class_number', 'semester_number');
        });

        Schema::rename('class_subject', 'semester_subject');
        Schema::table('semester_subject', function (Blueprint $table) {
            $table->renameColumn('school_class_id', 'semester_id');
        });

        // Courses: semester instead of school class; programs many-to-many.
        Schema::create('course_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->unique(['course_id', 'program_id']);
            $table->timestamps();
        });
        // Preserve any existing single-program assignment before dropping it.
        DB::statement(
            'INSERT INTO course_program (course_id, program_id, created_at, updated_at) '
            .'SELECT id, stream_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM courses WHERE stream_id IS NOT NULL'
        );
        Schema::table('courses', function (Blueprint $table) {
            $table->renameColumn('school_class_id', 'semester_id');
            $table->dropConstrainedForeignId('stream_id');
        });

        // Live classes and materials: semester + optional program.
        Schema::table('live_classes', function (Blueprint $table) {
            $table->renameColumn('school_class_id', 'semester_id');
        });
        Schema::table('live_classes', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->after('course_id')
                ->constrained()->nullOnDelete();
        });

        Schema::table('study_materials', function (Blueprint $table) {
            $table->renameColumn('school_class_id', 'semester_id');
        });
        Schema::table('study_materials', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->after('academic_level_id')
                ->constrained()->nullOnDelete();
        });

        // Enquiries/testimonials describe a program (+ semester), not a class.
        Schema::table('enquiries', function (Blueprint $table) {
            $table->renameColumn('class_label', 'program_label');
        });
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('semester_label', 50)->nullable()->after('program_label');
        });
        Schema::table('testimonials', function (Blueprint $table) {
            $table->renameColumn('class_label', 'program_label');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->renameColumn('program_label', 'class_label');
        });
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn('semester_label');
            $table->renameColumn('program_label', 'class_label');
        });

        Schema::table('study_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->renameColumn('semester_id', 'school_class_id');
        });
        Schema::table('live_classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->renameColumn('semester_id', 'school_class_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->renameColumn('semester_id', 'school_class_id');
            $table->foreignId('stream_id')->nullable()->constrained('programs')->nullOnDelete();
        });
        Schema::dropIfExists('course_program');

        Schema::table('semester_subject', function (Blueprint $table) {
            $table->renameColumn('semester_id', 'school_class_id');
        });
        Schema::rename('semester_subject', 'class_subject');

        Schema::table('semesters', function (Blueprint $table) {
            $table->renameColumn('semester_number', 'class_number');
        });
        Schema::rename('semesters', 'school_classes');

        Schema::table('program_subject', function (Blueprint $table) {
            $table->renameColumn('program_id', 'stream_id');
        });
        Schema::rename('program_subject', 'stream_subject');

        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_level_id');
        });
        Schema::rename('programs', 'streams');

        Schema::table('academic_levels', function (Blueprint $table) {
            $table->renameColumn('range_label', 'class_range');
        });
    }
};
