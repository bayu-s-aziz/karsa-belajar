<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('category', 40);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition', 30)->default('baik');
            $table->text('description')->nullable();
            $table->string('photo_public_path')->nullable();
            $table->boolean('is_public_featured')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category', 'condition'], 'facilities_cat_cond_idx');
            $table->index(['is_public_featured', 'sort_order'], 'facilities_pub_sort_idx');
        });

        Schema::create('facility_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('booked_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('purpose', 180);
            $table->text('notes')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 30)->default('diajukan');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'status', 'starts_at', 'ends_at'], 'facility_bookings_conflict_idx');
            $table->index(['booked_by', 'status'], 'facility_bookings_user_status_idx');
        });

        Schema::create('tbm_collections', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('title', 180);
            $table->string('author', 120);
            $table->string('publisher', 120)->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->string('category', 60);
            $table->string('isbn', 30)->nullable();
            $table->unsignedInteger('stock_total')->default(1);
            $table->unsignedInteger('stock_available')->default(1);
            $table->text('synopsis')->nullable();
            $table->boolean('is_featured_public')->default(true);
            $table->timestamps();

            $table->index(['is_featured_public', 'category'], 'tbm_pub_cat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbm_collections');
        Schema::dropIfExists('facility_bookings');
        Schema::dropIfExists('facilities');
    }
};
