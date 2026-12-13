<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch 9 — composite indexes for the hot query shapes (student
 * order history, revenue reports, timetable, pending queues).
 * Single-column FK/status indexes already exist from earlier batches.
 * Index names are kept short (<64 chars) for MySQL.
 */
return new class extends Migration
{
    /** @var array<string, array<int, array{0: string, 1: array<int, string>}>> */
    private array $indexes = [
        'orders' => [
            ['orders_user_status_idx', ['user_id', 'status']],
            ['orders_status_paid_idx', ['status', 'paid_at']],
            ['orders_course_status_idx', ['course_id', 'status']],
        ],
        'enrolments' => [
            ['enrolments_status_created_idx', ['status', 'requested_at']],
        ],
        'live_classes' => [
            ['live_classes_course_starts_idx', ['course_id', 'starts_at']],
            ['live_classes_status_starts_idx', ['status', 'starts_at']],
        ],
        'enquiries' => [
            ['enquiries_status_created_idx', ['status', 'created_at']],
        ],
        'lesson_progress' => [
            ['lesson_progress_lesson_done_idx', ['lesson_id', 'completed_at']],
        ],
        'class_attendance' => [
            ['class_attendance_user_joined_idx', ['user_id', 'joined_at']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as [$name, $columns]) {
                    $blueprint->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as [$name]) {
                    $blueprint->dropIndex($name);
                }
            });
        }
    }
};
