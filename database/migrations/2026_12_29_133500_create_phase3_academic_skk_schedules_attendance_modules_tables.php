<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_skk_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_level_id')->constrained('program_levels')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->unsignedSmallInteger('skk_target')->default(2);
            $table->decimal('recommended_face_to_face_hours', 4, 1)->default(1.0);
            $table->decimal('recommended_tutorial_hours', 4, 1)->default(1.0);
            $table->decimal('recommended_independent_hours', 4, 1)->default(1.0);
            $table->text('learning_outcomes_summary')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['program_level_id', 'subject_id'], 'curr_skk_level_subject_uniq');
        });

        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('starts_time');
            $table->time('ends_time');
            $table->string('learning_mode', 30);
            $table->string('meeting_url_or_location', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['day_of_week', 'starts_time', 'is_active'], 'class_schedules_day_time_idx');
            $table->index(['facility_id', 'day_of_week', 'is_active'], 'class_schedules_facility_day_idx');
        });

        Schema::create('teaching_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->restrictOnDelete();
            $table->foreignId('class_schedule_id')->nullable()->constrained('class_schedules')->nullOnDelete();
            $table->unsignedSmallInteger('meeting_number');
            $table->date('session_date');
            $table->time('starts_time')->nullable();
            $table->time('ends_time')->nullable();
            $table->string('learning_mode', 30);
            $table->decimal('duration_hours', 4, 2)->default(2.00);
            $table->string('topic', 200);
            $table->text('activity_summary');
            $table->text('obstacles_notes')->nullable();
            $table->unsignedSmallInteger('present_count')->default(0);
            $table->unsignedSmallInteger('excused_count')->default(0);
            $table->unsignedSmallInteger('sick_count')->default(0);
            $table->unsignedSmallInteger('absent_count')->default(0);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['teaching_assignment_id', 'meeting_number'], 'teaching_journals_assign_meeting_uniq');
            $table->index(['session_date', 'learning_mode'], 'teaching_journals_date_mode_idx');
        });

        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_journal_id')->constrained('teaching_journals')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['teaching_journal_id', 'student_id'], 'student_attendances_journal_student_uniq');
            $table->index(['student_id', 'status'], 'student_attendances_student_status_idx');
        });

        Schema::create('learning_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('unit_label', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('learning_mode', 30)->default('mandiri');
            $table->string('external_video_url', 500)->nullable();
            $table->foreignId('attachment_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['teaching_assignment_id', 'is_published'], 'learning_modules_assign_pub_idx');
        });

        Schema::create('learning_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('learning_module_id')->nullable()->constrained('learning_modules')->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions');
            $table->string('learning_mode', 30)->default('mandiri');
            $table->dateTime('due_at');
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->boolean('allow_late_submission')->default(true);
            $table->foreignId('attachment_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['teaching_assignment_id', 'is_published', 'due_at'], 'learning_assignments_assign_due_idx');
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_assignment_id')->constrained('learning_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->string('external_link', 500)->nullable();
            $table->foreignId('attachment_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->dateTime('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->string('status', 30)->default('dikumpulkan');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('tutor_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['learning_assignment_id', 'student_id'], 'assignment_submissions_assign_student_uniq');
            $table->index(['student_id', 'status'], 'assignment_submissions_student_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('learning_assignments');
        Schema::dropIfExists('learning_modules');
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('teaching_journals');
        Schema::dropIfExists('class_schedules');
        Schema::dropIfExists('curriculum_skk_allocations');
    }
};
