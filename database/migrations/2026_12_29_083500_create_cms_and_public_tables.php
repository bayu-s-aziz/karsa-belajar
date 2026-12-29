<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('type', 30);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'sort_order'], 'cms_categories_type_sort_idx');
        });

        Schema::create('cms_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('cms_categories')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('type', 30)->default('berita');
            $table->text('excerpt');
            $table->longText('content_html');
            $table->string('thumbnail_public_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->string('meta_title', 160)->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->index(['status', 'type', 'published_at'], 'cms_posts_status_type_pub_idx');
        });

        Schema::create('cms_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->longText('description_html');
            $table->string('location', 180);
            $table->string('learning_mode', 30)->default('tatap_muka');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('terbit');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_at'], 'cms_events_status_starts_idx');
        });

        Schema::create('cms_albums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('cms_categories')->nullOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->date('event_date');
            $table->string('cover_public_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'event_date'], 'cms_albums_pub_date_idx');
        });

        Schema::create('cms_album_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('album_id')->constrained('cms_albums')->cascadeOnDelete();
            $table->string('photo_public_path');
            $table->string('caption', 220)->nullable();
            $table->string('alt_text', 220);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['album_id', 'sort_order'], 'cms_album_photos_album_sort_idx');
        });

        Schema::create('cms_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('cms_categories')->restrictOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();
            $table->string('file_public_path');
            $table->string('original_filename', 200);
            $table->unsignedBigInteger('file_size_bytes');
            $table->string('mime_type', 120);
            $table->unsignedInteger('download_count')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'category_id'], 'cms_downloads_pub_cat_idx');
        });

        Schema::create('cms_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('cms_categories')->nullOnDelete();
            $table->string('question', 255);
            $table->text('answer_html');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'sort_order'], 'cms_faqs_pub_sort_idx');
        });

        Schema::create('alumni_testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->string('alumni_name', 150);
            $table->string('program_label', 120);
            $table->string('current_occupation_or_campus', 160);
            $table->text('quote_text');
            $table->string('photo_public_path')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('curated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'sort_order'], 'alumni_testimonials_pub_sort_idx');
        });

        Schema::create('public_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            $table->string('sender_name', 150);
            $table->string('sender_phone', 30);
            $table->string('sender_email', 150)->nullable();
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 20)->default('baru');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'public_inquiries_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_inquiries');
        Schema::dropIfExists('alumni_testimonials');
        Schema::dropIfExists('cms_faqs');
        Schema::dropIfExists('cms_downloads');
        Schema::dropIfExists('cms_album_photos');
        Schema::dropIfExists('cms_albums');
        Schema::dropIfExists('cms_events');
        Schema::dropIfExists('cms_posts');
        Schema::dropIfExists('cms_categories');
    }
};
