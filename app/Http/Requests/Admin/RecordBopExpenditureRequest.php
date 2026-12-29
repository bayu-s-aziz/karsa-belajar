<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecordBopExpenditureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('bop.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bop_budget_item_id' => ['required', 'integer', 'exists:bop_budget_items,id'],
            'cash_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'expenditure_date' => ['required', 'date'],
            'recipient_name' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'payment_method' => ['required', 'string', 'in:tunai,transfer_bank'],
            'proof_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bop_budget_item_id.required' => 'Pos RKAS BOP wajib dipilih.',
            'recipient_name.required' => 'Nama toko / penerima pembayaran wajib diisi.',
            'description.required' => 'Uraian belanja SPJ wajib diisi.',
            'amount.gt' => 'Nominal belanja BOP harus lebih besar dari Rp 0.',
            'proof_file.required' => 'Bukti kuitansi / nota belanja BOP wajib diunggah untuk tertib SPJ.',
            'proof_file.mimes' => 'Bukti nota BOP harus berupa PDF atau gambar (JPG, PNG, WEBP).',
            'proof_file.max' => 'Ukuran berkas nota BOP maksimal 5 MB.',
        ];
    }
}
