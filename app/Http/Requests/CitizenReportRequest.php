<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CitizenReportRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'market_id' => ['required', 'integer', 'exists:markets,id'],
            'commodity_id' => ['required', 'integer', 'exists:commodities,id'],
            'reporter_name' => ['required', 'string', 'max:100'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
            'reported_price' => ['nullable', 'numeric', 'min:100', 'max:10000000', 'required_without:stock_status'],
            'stock_status' => ['nullable', Rule::in(['tersedia', 'menipis', 'kosong']), 'required_without:reported_price'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
