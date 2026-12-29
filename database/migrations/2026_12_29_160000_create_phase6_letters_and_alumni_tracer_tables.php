<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 60)->unique();
            $table->string('letter_type', 40); // aktif_belajar|mutasi_pindah|tugas_tutor|undangan_resmi|keterangan_lulus
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('recipient_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('recipient_tutor_id')->nullable()->constrained('tutors')->nullOnDelete();
            $table->string('recipient_name', 160);
            $table->string('recipient_subtitle', 160)->nullable();
            $table->string('subject', 220);
            $table->string('purpose', 300)->nullable();
            $table->text('body_notes')->nullable();
            $table->string('destination_institution', 180)->nullable();
            $table->date('event_or_effective_date')->nullable();
            $table->string('event_time_or_duration', 100)->nullable();
            $table->string('event_location', 200)->nullable();
            $table->date('issued_date');
            $table->string('status', 20)->default('terbit'); // terbit|dicabut
            $table->string('revoked_reason', 400)->nullable();
            $table->foreignId('document_verification_id')->nullable()->constrained('document_verifications')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['letter_type', 'status'], 'official_letters_type_status_idx');
            $table->index(['recipient_student_id', 'status'], 'official_letters_wb_status_idx');
            $table->index(['recipient_tutor_id', 'status'], 'official_letters_tutor_status_idx');
        });

        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('letter_type', 40); // aktif_belajar|mutasi_pindah|keterangan_lulus
            $table->string('purpose', 300);
            $table->string('destination_institution', 180)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 25)->default('diajukan'); // diajukan|disetujui|ditolak
            $table->foreignId('official_letter_id')->nullable()->constrained('official_letters')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 400)->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status'], 'letter_requests_wb_status_idx');
            $table->index(['status', 'created_at'], 'letter_requests_status_created_idx');
        });

        Schema::create('alumni_tracers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
            $table->unsignedSmallInteger('graduation_year');
            $table->string('activity_status', 40); // lanjut_pendidikan|bekerja|wirausaha|mencari_kerja|lainnya
            $table->string('destination_institution', 180)->nullable();
            $table->string('position_or_major', 160)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('skill_relevance', 30)->default('sangat_relevan'); // sangat_relevan|relevan|cukup|kurang
            $table->string('income_bracket', 40)->nullable(); // belum_berpenghasilan|di_bawah_umr|setara_umr|di_atas_umr
            $table->string('contact_phone', 40)->nullable();
            $table->text('testimonial_quote')->nullable();
            $table->boolean('is_featured_testimonial')->default(false);
            $table->foreignId('alumni_testimonial_id')->nullable()->constrained('alumni_testimonials')->nullOnDelete();
            $table->date('recorded_at');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['activity_status', 'graduation_year'], 'alumni_tracers_activity_year_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_tracers');
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('official_letters');
    }
};
