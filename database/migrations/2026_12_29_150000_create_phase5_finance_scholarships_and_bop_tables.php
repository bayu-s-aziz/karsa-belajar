<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 160);
            $table->string('category', 30); // aset|liabilitas|aset_neto|penghasilan|beban
            $table->string('normal_balance', 10); // debit|kredit
            $table->string('fund_restriction', 30)->default('tanpa_pembatasan'); // tanpa_pembatasan|dengan_pembatasan
            $table->boolean('is_cash_account')->default(false);
            $table->boolean('is_bop_cash')->default(false);
            $table->decimal('current_balance', 15, 2)->default(0.00);
            $table->boolean('is_system')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active'], 'finance_accounts_cat_active_idx');
            $table->index(['is_cash_account', 'is_active'], 'finance_accounts_cash_active_idx');
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number', 40)->unique();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->date('entry_date');
            $table->string('reference_type', 60); // tagihan_wb|penyesuaian_beasiswa|pembayaran_wb|penerimaan_bop|belanja_bop|kas_umum|pembalik
            $table->string('source_type', 120)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description', 500);
            $table->decimal('total_debit', 15, 2);
            $table->decimal('total_credit', 15, 2);
            $table->string('status', 20)->default('diposting'); // diposting|dibatalkan
            $table->foreignId('reverses_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('reversed_by_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->string('reversal_reason', 400)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entry_date', 'status'], 'journal_entries_date_status_idx');
            $table->index(['reference_type', 'entry_date'], 'journal_entries_ref_date_idx');
            $table->index(['source_type', 'source_id'], 'journal_entries_source_idx');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('finance_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            $table->string('memo', 300)->nullable();
            $table->timestamps();

            $table->index(['finance_account_id', 'journal_entry_id'], 'journal_lines_account_entry_idx');
        });

        Schema::create('fee_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 160);
            $table->foreignId('education_program_id')->nullable()->constrained('education_programs')->nullOnDelete();
            $table->string('category', 40); // pendaftaran|iuran_bulanan|ujian_praktik|modul_keterampilan|lainnya
            $table->string('billing_frequency', 20)->default('bulanan'); // sekali|bulanan|semester
            $table->decimal('default_amount', 15, 2);
            $table->boolean('is_mandatory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['education_program_id', 'is_active'], 'fee_components_prog_active_idx');
        });

        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('scholarship_code', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('fee_component_id')->nullable()->constrained('fee_components')->nullOnDelete();
            $table->string('aid_category', 40); // yatim_piatu|dhuafa|penerima_bansos|prestasi_akademik|subsidi_silang_lembaga
            $table->string('public_friendly_label', 160);
            $table->string('discount_type', 30); // pembebasan_penuh|persentase|nominal_tetap
            $table->decimal('discount_value', 15, 2)->default(0.00);
            $table->string('status', 20)->default('diajukan'); // diajukan|disetujui|ditolak
            $table->text('submission_notes')->nullable();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_notes', 400)->nullable();
            $table->timestamps();

            $table->index(['student_id', 'academic_year_id', 'status'], 'student_scholarships_wb_ay_status_idx');
            $table->index(['status', 'academic_year_id'], 'student_scholarships_status_ay_idx');
        });

        Schema::create('student_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('fee_component_id')->nullable()->constrained('fee_components')->nullOnDelete();
            $table->foreignId('student_scholarship_id')->nullable()->constrained('student_scholarships')->nullOnDelete();
            $table->string('title', 180);
            $table->string('period_label', 80)->nullable();
            $table->date('due_date');
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->string('scholarship_public_label', 160)->nullable();
            $table->decimal('net_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0.00);
            $table->string('status', 25)->default('belum_bayar'); // belum_bayar|sebagian|lunas|bebas_biaya|dibatalkan
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->string('notes', 400)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status'], 'student_invoices_wb_status_idx');
            $table->index(['academic_year_id', 'status', 'due_date'], 'student_invoices_ay_status_due_idx');
        });

        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 40)->nullable()->unique();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('cash_account_id')->nullable()->constrained('finance_accounts')->restrictOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 30); // tunai|transfer_bank|qris
            $table->string('reference_number', 100)->nullable();
            $table->string('status', 25)->default('sah'); // menunggu_verifikasi|sah|ditolak|dibatalkan
            $table->foreignId('proof_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('document_verification_id')->nullable()->constrained('document_verifications')->nullOnDelete();
            $table->string('notes', 400)->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversal_reason', 400)->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status'], 'student_payments_wb_status_idx');
            $table->index(['status', 'payment_date'], 'student_payments_status_date_idx');
        });

        Schema::create('bop_budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('component_code', 30);
            $table->string('juknis_category', 50); // standar_isi_kurikulum|penyelenggaraan_pembelajaran|evaluasi_upk|sarana_tbm_praktik|daya_jasa_pelaporan
            $table->string('component_name', 200);
            $table->foreignId('expense_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->string('unit_label', 60)->default('Paket Kegiatan');
            $table->decimal('allocated_amount', 15, 2);
            $table->decimal('realized_amount', 15, 2)->default(0.00);
            $table->string('notes', 400)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['fiscal_year', 'component_code'], 'bop_budget_year_code_uniq');
            $table->index(['fiscal_year', 'juknis_category'], 'bop_budget_year_cat_idx');
        });

        Schema::create('bop_grant_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_code', 40)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('stage_label', 80);
            $table->date('received_date');
            $table->decimal('amount', 15, 2);
            $table->foreignId('cash_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->string('sp2d_or_reference_number', 100)->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->string('notes', 400)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fiscal_year', 'received_date'], 'bop_grant_year_date_idx');
        });

        Schema::create('bop_expenditures', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 40)->unique();
            $table->foreignId('bop_budget_item_id')->constrained('bop_budget_items')->restrictOnDelete();
            $table->foreignId('cash_account_id')->constrained('finance_accounts')->restrictOnDelete();
            $table->date('expenditure_date');
            $table->string('recipient_name', 160);
            $table->string('description', 500);
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 30)->default('transfer_bank'); // tunai|transfer_bank
            $table->string('status', 20)->default('sah'); // sah|dibatalkan
            $table->foreignId('proof_document_id')->nullable()->constrained('private_documents')->nullOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reversal_reason', 400)->nullable();
            $table->timestamps();

            $table->index(['bop_budget_item_id', 'status'], 'bop_exp_budget_status_idx');
            $table->index(['expenditure_date', 'status'], 'bop_exp_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bop_expenditures');
        Schema::dropIfExists('bop_grant_receipts');
        Schema::dropIfExists('bop_budget_items');
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_invoices');
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('fee_components');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('finance_accounts');
    }
};
