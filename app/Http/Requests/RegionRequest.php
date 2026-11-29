<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('region')?->id;
        return [
            'name' => ['required', 'string', 'max:100',
                Rule::unique('regions')->where('city', $this->input('city'))->ignore($id)],
            'city' => ['required', 'string', 'max:100'],
        ];
    }
}
