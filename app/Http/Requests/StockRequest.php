<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'min_threshold' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
        ];
    }
}
