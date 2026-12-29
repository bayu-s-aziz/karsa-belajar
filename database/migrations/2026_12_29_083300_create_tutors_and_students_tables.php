<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('employee_number', 30)->unique();
            $table->string('nuptk', 20)->nullable()->unique();
            $table->char('nik', 16)->unique();
            $table->string('full_name', 150);
            $table->string('front_title', 30)->nullable();
            $table->string('back_title', 50)->nullable();
            $table->char('gender', 1);
            $table->string('birth_place', 80);
            $table->date('birth_date');
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->text('address');
            $table->string('highest_education', 20);
            $table->string('major', 100)->nullable();
            $table->string('university', 120)->nullable();
            $table->boolean('is_certified')->default(false);
            $table->string('certification_number', 60)->nullable();
            $table->string('specialization', 120);
            $table->string('employment_status', 40)->default('tetap_yayasan');
            $table->decimal('honorarium_rate_per_hour', 15, 2)->default(0);
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_public_web')->default(false);
            $table->text('public_bio')->nullable();
            $table->string('photo_public_path')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'show_on_public_web'], 'tutors_active_public_idx');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nis_local', 25)->unique();
            $table->char('nisn', 10)->nullable()->unique();
            $table->char('nik', 16)->unique();
            $table->char('kk_number', 16)->nullable();
            $table->string('full_name', 150)->index();
            $table->char('gender', 1);
            $table->string('birth_place', 80);
            $table->date('birth_date');
            $table->string('religion', 30)->default('Islam');
            $table->string('marital_status', 30)->default('belum_kawin');
            $table->string('occupation', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address');
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->foreignId('current_program_level_id')->constrained('program_levels')->restrictOnDelete();
            $table->foreignId('enrolled_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->date('entry_date');
            $table->string('entry_type', 30)->default('baru');
            $table->string('preferred_learning_mode', 30)->default('tatap_muka');
            $table->string('dapodik_sync_status', 30)->default('lengkap');
            $table->string('status', 30)->default('aktif');
            $table->date('graduation_date')->nullable();
            $table->string('diploma_serial_number', 50)->nullable()->unique();
            $table->timestamps();

            $table->index(['status', 'education_program_id'], 'students_status_program_idx');
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('relationship', 30);
            $table->string('full_name', 150);
            $table->char('nik', 16)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->boolean('is_primary_contact')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'student_id'], 'student_guardians_user_student_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('tutors');
    }
};
