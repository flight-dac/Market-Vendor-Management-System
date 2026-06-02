<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'national_id' => 'required|string|max:30|unique:vendors,national_id',
            'business_type' => 'required|string|max:80',
            'business_name' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'national_id.unique' => 'A vendor with this National ID already exists.',
            'full_name.required' => 'Full name is required.',
            'phone.required' => 'Phone number is required.',
            'business_type.required' => 'Business type is required.',
        ];
    }
}
