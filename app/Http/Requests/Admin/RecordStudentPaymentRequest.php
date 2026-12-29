<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecordStudentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('finance.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_invoice_id' => ['required', 'integer', 'exists:student_invoices,id'],
            'cash_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'payment_method' => ['required', 'string', 'in:tunai,transfer_bank,qris'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:400'],
            'proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cash_account_id.required' => 'Akun kas/bank penerima wajib dipilih.',
            'amount.gt' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
            'proof_file.mimes' => 'Bukti bayar harus berupa PDF atau gambar (JPG, PNG, WEBP).',
            'proof_file.max' => 'Ukuran bukti bayar maksimal 4 MB.',
        ];
    }
}
