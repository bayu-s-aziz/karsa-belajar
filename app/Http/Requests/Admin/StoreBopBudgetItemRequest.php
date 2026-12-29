<?php

namespace App\Http\Requests\Admin;

use App\Models\BopBudgetItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBopBudgetItemRequest extends FormRequest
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
        /** @var BopBudgetItem|null $budgetItem */
        $budgetItem = $this->route('budgetItem');
        $fiscalYear = (int) $this->input('fiscal_year', $budgetItem?->fiscal_year ?? now()->year);

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'component_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('bop_budget_items', 'component_code')
                    ->where(fn ($q) => $q->where('fiscal_year', $fiscalYear))
                    ->ignore($budgetItem?->id),
            ],
            'juknis_category' => ['required', 'string', 'in:standar_isi_kurikulum,penyelenggaraan_pembelajaran,evaluasi_upk,sarana_tbm_praktik,daya_jasa_pelaporan'],
            'component_name' => ['required', 'string', 'max:200'],
            'expense_account_id' => ['required', 'integer', 'exists:finance_accounts,id'],
            'unit_label' => ['nullable', 'string', 'max:60'],
            'allocated_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'notes' => ['nullable', 'string', 'max:400'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'component_code.unique' => 'Kode pos RKAS tersebut sudah terdaftar pada tahun anggaran yang sama.',
            'allocated_amount.gt' => 'Pagu anggaran RKAS harus lebih besar dari Rp 0.',
        ];
    }
}
