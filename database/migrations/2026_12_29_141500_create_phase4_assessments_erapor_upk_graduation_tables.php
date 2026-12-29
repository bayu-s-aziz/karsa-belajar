<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('formative_score', 5, 2)->nullable();
            $table->decimal('summative_score', 5, 2)->nullable();
            $table->decimal('practical_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->default(0);
            $table->char('predicate', 1)->default('C');
            $table->decimal('minimum_mastery_target', 5, 2)->default(70);
            $table->boolean('is_skk_achieved')->default(false);
            $table->unsignedSmallInteger('skk_earned')->default(0);
            $table->text('competency_description')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->unique(['teaching_assignment_id', 'student_id'], 'subj_assessments_assign_student_uniq');
            $table->index(['student_id', 'is_skk_achieved'], 'subj_assessments_student_skk_idx');
        });

        Schema::create('semester_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('study_group_id')->constrained('study_groups')->restrictOnDelete();
            $table->foreignId('program_level_id')->constrained('program_levels')->restrictOnDelete();
            $table->string('report_number', 60)->unique();
            $table->decimal('average_score', 5, 2)->default(0);
            $table->unsignedSmallInteger('total_skk_load')->default(0);
            $table->unsignedSmallInteger('total_skk_earned')->default(0);
            $table->unsignedSmallInteger('cumulative_skk_earned')->default(0);
            $table->unsignedSmallInteger('present_days')->default(0);
            $table->unsignedSmallInteger('excused_days')->default(0);
            $table->unsignedSmallInteger('sick_days')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->text('homeroom_notes')->nullable();
            $table->string('promotion_decision', 40)->nullable();
            $table->string('status', 30)->default('draft');
            $table->date('issued_date')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('document_verification_id')->nullable()->constrained('document_verifications')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'semester_id'], 'semester_reports_student_sem_uniq');
            $table->index(['semester_id', 'study_group_id', 'status'], 'semester_reports_sem_group_status_idx');
        });

        Schema::create('upk_exam_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('exam_number', 40)->nullable();
            $table->decimal('written_score', 5, 2)->nullable();
            $table->decimal('practical_score', 5, 2)->nullable();
            $table->decimal('final_upk_score', 5, 2)->default(0);
            $table->boolean('is_passed')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'student_id', 'subject_id'], 'upk_records_ay_student_subj_uniq');
            $table->index(['academic_year_id', 'is_passed'], 'upk_records_ay_passed_idx');
        });

        Schema::create('graduation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('student_id')->unique()->constrained('students')->restrictOnDelete();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->foreignId('final_study_group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->string('skl_number', 80)->unique();
            $table->string('exam_participant_number', 40)->nullable();
            $table->decimal('report_average_score', 5, 2)->default(0);
            $table->decimal('upk_average_score', 5, 2)->default(0);
            $table->decimal('final_graduation_score', 5, 2)->default(0);
            $table->unsignedSmallInteger('total_skk_earned')->default(0);
            $table->unsignedSmallInteger('skk_target_required')->default(0);
            $table->string('decision', 25)->default('lulus');
            $table->date('graduation_date');
            $table->date('plenary_meeting_date')->nullable();
            $table->string('diploma_serial_number', 50)->nullable()->unique();
            $table->date('diploma_issued_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('document_verification_id')->nullable()->constrained('document_verifications')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_year_id', 'education_program_id', 'decision'], 'grad_records_ay_prog_dec_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graduation_records');
        Schema::dropIfExists('upk_exam_records');
        Schema::dropIfExists('semester_reports');
        Schema::dropIfExists('subject_assessments');
    }
};
