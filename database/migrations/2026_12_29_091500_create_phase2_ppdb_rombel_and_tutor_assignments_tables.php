<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unsignedTinyInteger('term_number');
            $table->string('name', 60);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('report_date')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();

            $table->unique(['academic_year_id', 'term_number'], 'semesters_ay_term_uniq');
        });

        Schema::create('study_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->foreignId('program_level_id')->constrained('program_levels')->restrictOnDelete();
            $table->foreignId('homeroom_tutor_id')->nullable()->constrained('tutors')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 140);
            $table->string('default_learning_mode', 30)->default('tatap_muka');
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['academic_year_id', 'education_program_id', 'is_active'], 'study_groups_ay_prog_active_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('current_study_group_id')
                ->nullable()
                ->after('current_program_level_id')
                ->constrained('study_groups')
                ->nullOnDelete();

            $table->index(['status', 'current_study_group_id'], 'students_status_rombel_idx');
        });

        Schema::create('study_group_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_group_id')->constrained('study_groups')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('enrolled_at');
            $table->string('status', 30)->default('aktif');
            $table->timestamps();

            $table->unique(['study_group_id', 'student_id'], 'sge_rombel_student_uniq');
            $table->index(['student_id', 'status'], 'sge_student_status_idx');
        });

        Schema::create('student_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->foreignId('from_study_group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->foreignId('to_study_group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->date('effective_date');
            $table->string('reference_number', 80)->nullable();
            $table->text('reason');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'effective_date'], 'student_histories_student_date_idx');
        });

        Schema::create('ppdb_waves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->date('registration_start');
            $table->date('registration_end');
            $table->unsignedSmallInteger('quota')->default(100);
            $table->decimal('registration_fee', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ppdb_applications', function (Blueprint $table) {
            $table->id();
            $table->string('registration_number', 30)->unique();
            $table->foreignId('ppdb_wave_id')->constrained('ppdb_waves')->restrictOnDelete();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->foreignId('target_program_level_id')->nullable()->constrained('program_levels')->nullOnDelete();
            $table->string('entry_channel', 25)->default('online');
            $table->string('applicant_type', 25)->default('reguler');

            $table->string('full_name', 150);
            $table->char('nik', 16)->index();
            $table->char('kk_number', 16)->nullable();
            $table->char('nisn', 10)->nullable()->index();
            $table->char('gender', 1);
            $table->string('birth_place', 80);
            $table->date('birth_date');
            $table->string('religion', 30)->default('Islam');
            $table->string('marital_status', 30)->default('belum_kawin');
            $table->string('occupation', 80)->nullable();
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('address');
            $table->string('rt_rw', 15)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();

            $table->string('previous_school_name', 150)->nullable();
            $table->string('previous_school_npsn', 12)->nullable();
            $table->string('last_education_completed', 60)->nullable();
            $table->unsignedSmallInteger('leave_year')->nullable();
            $table->text('drop_out_reason')->nullable();
            $table->string('preferred_learning_mode', 30)->default('tatap_muka');

            $table->string('father_name', 150)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_relationship', 30)->default('orang_tua');
            $table->char('guardian_nik', 16)->nullable();
            $table->string('guardian_phone', 30);
            $table->string('guardian_occupation', 100)->nullable();
            $table->string('economic_condition', 30)->default('umum');

            $table->string('status', 30)->default('menunggu_verifikasi');
            $table->text('revision_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('assigned_program_level_id')->nullable()->constrained('program_levels')->nullOnDelete();
            $table->foreignId('assigned_study_group_id')->nullable()->constrained('study_groups')->nullOnDelete();
            $table->foreignId('converted_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'education_program_id', 'created_at'], 'ppdb_apps_status_prog_created_idx');
            $table->index(['ppdb_wave_id', 'status'], 'ppdb_apps_wave_status_idx');
            $table->index(['registration_number', 'birth_date'], 'ppdb_apps_lookup_idx');
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('group_category', 40)->default('kelompok_umum');
            $table->unsignedSmallInteger('default_skk_weight')->default(2);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['education_program_id', 'group_category', 'sort_order'], 'subjects_prog_group_sort_idx');
        });

        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('study_group_id')->constrained('study_groups')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('tutor_id')->constrained('tutors')->restrictOnDelete();
            $table->unsignedSmallInteger('skk_weight')->default(2);
            $table->decimal('planned_weekly_hours', 4, 2)->default(2.00);
            $table->string('learning_mode', 30)->default('tatap_muka');
            $table->string('notes', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['semester_id', 'study_group_id', 'subject_id'], 'teaching_assign_sem_rombel_subj_uniq');
            $table->index(['tutor_id', 'semester_id', 'is_active'], 'teaching_assign_tutor_sem_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('ppdb_applications');
        Schema::dropIfExists('ppdb_waves');
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('study_group_enrollments');

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_status_rombel_idx');
            $table->dropConstrainedForeignId('current_study_group_id');
        });

        Schema::dropIfExists('study_groups');
        Schema::dropIfExists('semesters');
    }
};
