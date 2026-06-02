<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $stallId = $this->route('id');
        return [
            'stall_number' => 'required|string|max:20|unique:stalls,stall_number,' . $stallId . ',stall_id',
            'location' => 'required|string|max:100',
            'section' => 'nullable|string|max:80',
            'size_sqm' => 'required|numeric|min:0.01',
            'monthly_fee' => 'required|numeric|min:100',
            'status' => 'required|in:Available,Occupied,Under Maintenance,Reserved',
            'description' => 'nullable|string',
        ];
    }
}
