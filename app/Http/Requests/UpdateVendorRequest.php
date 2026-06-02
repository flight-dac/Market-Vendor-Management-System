<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $vendorId = $this->route('id');
        return [
            'full_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'national_id' => 'required|string|max:30|unique:vendors,national_id,' . $vendorId . ',vendor_id',
            'business_type' => 'required|string|max:80',
            'business_name' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:255',
            'status' => 'required|in:Active,Inactive,Suspended',
            'notes' => 'nullable|string',
        ];
    }
}
