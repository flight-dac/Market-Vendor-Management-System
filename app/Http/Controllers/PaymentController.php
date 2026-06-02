<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Vendor;
use App\Models\Allocation;
use App\Http\Requests\StorePaymentRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $monthFilter = $request->get('month');

        $query = Payment::with(['vendor', 'recordedBy']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('vendor', fn($q) => $q->where('full_name', 'like', "%{$search}%"))
                  ->orWhere('receipt_number', 'like', "%{$search}%");
            });
        }

        if (!empty($monthFilter)) {
            $query->where('payment_month', $monthFilter);
        }

        $payments = $query->orderBy('payment_date', 'desc')
            ->paginate(config('app.items_per_page', 10));

        $months = Payment::select('payment_month')
            ->distinct()
            ->orderBy('payment_month', 'desc')
            ->get();

        return redirect('/market-management-system/payments/index.php');
    }

    public function store(StorePaymentRequest $request)
    {
        $receiptNumber = 'RCPT-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

        $payment = Payment::create([
            'vendor_id' => $request->vendor_id,
            'allocation_id' => $request->allocation_id,
            'amount' => $request->amount,
            'payment_date' => $request->payment_date,
            'payment_month' => $request->payment_month,
            'payment_method' => $request->payment_method,
            'transaction_ref' => $request->transaction_ref,
            'receipt_number' => $receiptNumber,
            'notes' => $request->notes,
            'recorded_by' => auth()->id(),
        ]);

        $vendor = Vendor::find($request->vendor_id);
        AuditService::log('Create', 'Payments', $payment->payment_id, "Recorded payment of {$request->amount} RWF from {$vendor->full_name}");
        session()->flash('success_message', "Payment recorded successfully! Receipt: {$receiptNumber}");

        return redirect('/market-management-system/payments/receipt.php?id=' . $payment->payment_id);
    }

    public function getVendorAllocationsAjax(Request $request)
    {
        $vendorId = $request->get('vendor_id');

        if (!$vendorId) {
            return response()->json([]);
        }

        $allocations = Allocation::with('stall')
            ->where('vendor_id', $vendorId)
            ->where('status', 'Active')
            ->get()
            ->map(fn($a) => [
                'allocation_id' => $a->allocation_id,
                'stall_number' => $a->stall->stall_number,
                'monthly_fee' => number_format($a->stall->monthly_fee, 0) . ' RWF',
            ]);

        return response()->json($allocations);
    }

    public function receipt($id)
    {
        return redirect('/market-management-system/payments/receipt.php?id=' . $id);
    }
}
