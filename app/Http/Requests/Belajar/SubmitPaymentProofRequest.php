<?php

namespace App\Http\Requests\Belajar;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'student_invoice_id' => ['required', 'integer', 'exists:student_invoices,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'payment_method' => ['required', 'string', 'in:transfer_bank,qris'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:400'],
            'proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.gt' => 'Nominal transfer harus lebih besar dari Rp 0.',
            'proof_file.required' => 'Unggah bukti transfer / pembayaran terlebih dahulu.',
            'proof_file.mimes' => 'Bukti transfer harus berformat PDF atau gambar (JPG, PNG, WEBP).',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ];
    }
}
