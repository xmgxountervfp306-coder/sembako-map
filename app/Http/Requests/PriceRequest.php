<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PriceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $store = $this->isMethod('post');
        return [
            'market_id' => [$store ? 'required' : 'prohibited', 'integer', 'exists:markets,id'],
            'commodity_id' => [$store ? 'required' : 'prohibited', 'integer', 'exists:commodities,id'],
            'recorded_at' => [$store ? 'nullable' : 'prohibited', 'date', 'before_or_equal:today'],
            'price' => ['required', 'numeric', 'min:100', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
