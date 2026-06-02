<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vendor;
use App\Models\Stall;
use App\Models\Allocation;
use App\Models\Payment;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('q');

        if (empty($query)) {
            return redirect('/market-management-system/search.php');
        }

        $search = "%{$query}%";

        $vendors = Vendor::where(function ($q) use ($search) {
            $q->where('full_name', 'like', $search)
              ->orWhere('phone', 'like', $search)
              ->orWhere('business_name', 'like', $search)
              ->orWhere('national_id', 'like', $search)
              ->orWhere('business_type', 'like', $search);
        })->limit(10)->get();

        $stalls = Stall::where(function ($q) use ($search) {
            $q->where('stall_number', 'like', $search)
              ->orWhere('location', 'like', $search)
              ->orWhere('section', 'like', $search);
        })->limit(10)->get();

        $allocations = Allocation::with(['vendor', 'stall'])
            ->whereHas('vendor', fn($q) => $q->where('full_name', 'like', $search))
            ->orWhereHas('stall', fn($q) => $q->where('stall_number', 'like', $search))
            ->limit(10)
            ->get();

        $payments = Payment::with('vendor')
            ->where(function ($q) use ($search) {
                $q->whereHas('vendor', fn($q) => $q->where('full_name', 'like', $search))
                  ->orWhere('receipt_number', 'like', $search)
                  ->orWhere('transaction_ref', 'like', $search);
            })
            ->limit(10)
            ->get();

        return redirect('/market-management-system/search.php?q=' . urlencode($query));
    }
}
