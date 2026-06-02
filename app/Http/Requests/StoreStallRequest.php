<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'stall_number' => 'required|string|max:20|unique:stalls,stall_number',
            'location' => 'required|string|max:100',
            'section' => 'nullable|string|max:80',
            'size_sqm' => 'required|numeric|min:0.01',
            'monthly_fee' => 'required|numeric|min:100',
            'description' => 'nullable|string',
        ];
    }
}
