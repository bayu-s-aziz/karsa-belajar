<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institution_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('short_name', 80);
            $table->string('tagline', 220)->nullable();
            $table->char('npsn', 8);
            $table->string('sk_pendirian_number', 120)->nullable();
            $table->date('sk_pendirian_date')->nullable();
            $table->string('operational_permit_number', 120)->nullable();
            $table->date('operational_permit_valid_until')->nullable();
            $table->string('accreditation_grade', 40)->default('Belum Terakreditasi');
            $table->string('accreditation_sk_number', 120)->nullable();
            $table->date('accreditation_valid_until')->nullable();
            $table->string('headmaster_name', 150);
            $table->string('headmaster_nip_nuptk', 40)->nullable();
            $table->string('treasurer_name', 150)->nullable();
            $table->string('operator_name', 150)->nullable();
            $table->longText('history_html')->nullable();
            $table->text('vision_text')->nullable();
            $table->json('missions_json')->nullable();
            $table->text('address');
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('map_embed_url')->nullable();
            $table->string('phone', 40);
            $table->string('whatsapp_number', 30);
            $table->string('email', 150);
            $table->string('service_hours', 180);
            $table->json('social_links_json')->nullable();
            $table->string('letterhead_institution_parent', 180)->nullable();
            $table->string('letterhead_subtitle', 180)->nullable();
            $table->string('letterhead_footer_text', 255)->nullable();
            $table->string('logo_public_path')->nullable();
            $table->string('hero_title', 200);
            $table->text('hero_subtitle');
            $table->string('hero_banner_public_path')->nullable();
            $table->foreignId('headmaster_signature_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->foreignId('institution_stamp_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->boolean('ppdb_is_open')->default(true);
            $table->string('ppdb_active_wave_label', 120)->default('Gelombang 1 Tahun Ajaran 2026/2027');
            $table->string('ppdb_period_label', 120)->nullable();
            $table->text('ppdb_information_html')->nullable();
            $table->string('seo_default_title', 160);
            $table->text('seo_default_description');
            $table->timestamps();
        });

        Schema::create('education_programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('slug', 100)->unique();
            $table->string('name', 150);
            $table->string('equivalency_label', 80);
            $table->string('category', 40);
            $table->string('target_age_description', 160);
            $table->json('learning_modes_json');
            $table->string('duration_description', 120);
            $table->unsignedSmallInteger('total_skk_target')->default(0);
            $table->json('requirements_json');
            $table->json('curriculum_highlights_json')->nullable();
            $table->text('summary');
            $table->longText('body_html');
            $table->string('cover_public_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_accepting_ppdb')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('meta_title', 160)->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order'], 'edu_programs_active_sort_idx');
            $table->index(['category', 'is_active'], 'edu_programs_cat_active_idx');
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 60);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('program_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('education_program_id')->constrained('education_programs')->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('phase_code', 15);
            $table->unsignedTinyInteger('grade_equivalent')->nullable();
            $table->unsignedSmallInteger('min_skk_required')->default(0);
            $table->timestamps();

            $table->index(['education_program_id', 'phase_code'], 'program_levels_prog_phase_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_levels');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('education_programs');
        Schema::dropIfExists('institution_profiles');
    }
};
