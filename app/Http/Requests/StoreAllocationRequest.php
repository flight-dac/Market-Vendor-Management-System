<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'vendor_id' => 'required|integer|exists:vendors,vendor_id',
            'stall_id' => 'required|integer|exists:stalls,stall_id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    public function messages(): array
    {
        return [
            'vendor_id.required' => 'Please select a vendor.',
            'stall_id.required' => 'Please select a stall.',
            'start_date.required' => 'Start date is required.',
        ];
    }
}
