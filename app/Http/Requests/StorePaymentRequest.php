<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'vendor_id' => 'required|integer|exists:vendors,vendor_id',
            'allocation_id' => 'nullable|integer|exists:allocations,allocation_id',
            'amount' => 'required|numeric|min:100',
            'payment_date' => 'required|date',
            'payment_month' => 'required|string|size:7',
            'payment_method' => 'required|in:Cash,Mobile Money,Bank Transfer,Cheque',
            'transaction_ref' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ];
    }
}
