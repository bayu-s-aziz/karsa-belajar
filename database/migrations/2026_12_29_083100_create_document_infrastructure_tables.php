<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key', 60)->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('private_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('documentable_type')->nullable();
            $table->unsignedBigInteger('documentable_id')->nullable();
            $table->string('category', 40);
            $table->string('disk', 20)->default('local');
            $table->string('storage_path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256_hash', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_status', 30)->default('valid');
            $table->text('verification_notes')->nullable();
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id', 'category'], 'private_docs_owner_cat_idx');
            $table->index(['category', 'verification_status'], 'private_docs_cat_status_idx');
        });

        Schema::create('document_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('verification_code', 32)->unique();
            $table->string('document_type', 40);
            $table->string('verifiable_type')->nullable();
            $table->unsignedBigInteger('verifiable_id')->nullable();
            $table->string('document_number', 80)->unique();
            $table->string('holder_name', 150);
            $table->string('holder_identifier_masked', 80)->nullable();
            $table->json('summary_json')->nullable();
            $table->timestamp('issued_at');
            $table->string('signer_name', 150);
            $table->string('signer_role', 100);
            $table->string('status', 20)->default('valid');
            $table->text('revoked_reason')->nullable();
            $table->unsignedInteger('scan_count')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();

            $table->index(['document_type', 'status'], 'doc_verifications_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_verifications');
        Schema::dropIfExists('private_documents');
        Schema::dropIfExists('document_sequences');
    }
};
