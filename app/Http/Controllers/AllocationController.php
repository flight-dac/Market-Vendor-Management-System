<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Vendor;
use App\Models\Stall;
use App\Models\AllocationHistory;
use App\Http\Requests\StoreAllocationRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AllocationController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $statusFilter = $request->get('status');

        $query = Allocation::with(['vendor', 'stall']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('vendor', fn($q) => $q->where('full_name', 'like', "%{$search}%"))
                  ->orWhereHas('stall', fn($q) => $q->where('stall_number', 'like', "%{$search}%"));
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $allocations = $query->orderBy('created_at', 'desc')
            ->paginate(config('app.items_per_page', 10));

        return redirect('/market-management-system/allocations/index.php');
    }

    public function store(StoreAllocationRequest $request)
    {
        $stall = Stall::findOrFail($request->stall_id);

        if (!$stall->isAvailable() && $stall->status !== 'Reserved') {
            session()->flash('error_message', 'Selected stall is not available. Current status: ' . $stall->status);
            return redirect()->back();
        }

        // Check if vendor already has an active allocation
        $existingAllocation = Allocation::where('vendor_id', $request->vendor_id)
            ->where('status', 'Active')
            ->first();

        if ($existingAllocation) {
            session()->flash('error_message', 'This vendor already has an active allocation. Please transfer or cancel the existing one first.');
            return redirect()->back();
        }

        // Check if stall already has active allocation
        $stallAllocation = Allocation::where('stall_id', $request->stall_id)
            ->where('status', 'Active')
            ->first();

        if ($stallAllocation) {
            session()->flash('error_message', 'This stall is already assigned to another vendor.');
            return redirect()->back();
        }

        DB::beginTransaction();
        try {
            $allocation = Allocation::create([
                'vendor_id' => $request->vendor_id,
                'stall_id' => $request->stall_id,
                'assigned_by' => auth()->id(),
                'allocation_date' => now()->format('Y-m-d'),
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
            ]);

            // Update stall status
            $stall->update(['status' => 'Occupied']);

            // Record in history
            AllocationHistory::create([
                'allocation_id' => $allocation->allocation_id,
                'vendor_id' => $allocation->vendor_id,
                'stall_id' => $allocation->stall_id,
                'action' => 'Created',
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            $vendor = Vendor::find($request->vendor_id);
            AuditService::log('Create', 'Allocations', $allocation->allocation_id, "Assigned stall to vendor: {$vendor->full_name}");
            session()->flash('success_message', 'Stall assigned successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error_message', 'Database error: ' . $e->getMessage());
        }

        return redirect('/market-management-system/allocations/index.php');
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'allocation_id' => 'required|integer|exists:allocations,allocation_id',
            'new_stall_id' => 'required|integer|exists:stalls,stall_id',
            'reason' => 'required|string',
        ]);

        $allocationId = $request->input('allocation_id');

        $allocation = Allocation::with(['vendor', 'stall'])
            ->where('allocation_id', $allocationId)
            ->where('status', 'Active')
            ->firstOrFail();

        $newStall = Stall::findOrFail($request->new_stall_id);
        $oldStallId = $allocation->stall_id;

        DB::beginTransaction();
        try {
            $vendorId = $allocation->vendor_id;

            // Update current allocation to Transferred
            $allocation->update([
                'stall_id' => $request->new_stall_id,
                'status' => 'Transferred',
                'transfer_reason' => $request->reason,
            ]);

            // Create new active allocation
            Allocation::create([
                'vendor_id' => $vendorId,
                'stall_id' => $request->new_stall_id,
                'assigned_by' => auth()->id(),
                'allocation_date' => now()->format('Y-m-d'),
                'start_date' => now()->format('Y-m-d'),
                'status' => 'Active',
            ]);

            // Update stall statuses
            Stall::where('stall_id', $oldStallId)->update(['status' => 'Available']);
            $newStall->update(['status' => 'Occupied']);

            // Record history
            AllocationHistory::create([
                'allocation_id' => $allocationId,
                'vendor_id' => $vendorId,
                'stall_id' => $request->new_stall_id,
                'action' => 'Transferred',
                'previous_stall_id' => $oldStallId,
                'new_stall_id' => $request->new_stall_id,
                'reason' => $request->reason,
                'performed_by' => auth()->id(),
            ]);

            DB::commit();

            AuditService::log('Transfer', 'Allocations', $allocationId, "Transferred {$allocation->vendor->full_name} from stall {$allocation->stall->stall_number}");
            session()->flash('success_message', 'Stall transfer completed successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error_message', 'Database error: ' . $e->getMessage());
        }

        return redirect('/market-management-system/allocations/index.php');
    }

    public function cancel(Request $request)
    {
        $request->validate([
            'allocation_id' => 'required|integer',
            'reason' => 'required|string',
        ]);

        $allocation = Allocation::with('vendor')
            ->where('allocation_id', $request->allocation_id)
            ->where('status', 'Active')
            ->firstOrFail();

        try {
            $allocation->cancel($request->reason);
            AuditService::log('Cancel', 'Allocations', $allocation->allocation_id, "Cancelled allocation for {$allocation->vendor->full_name}: {$request->reason}");
            session()->flash('success_message', 'Allocation cancelled successfully.');
        } catch (\Exception $e) {
            session()->flash('error_message', 'Error cancelling allocation.');
        }

        return redirect('/market-management-system/allocations/index.php');
    }

    public function show($id)
    {
        return redirect('/market-management-system/allocations/view.php?id=' . $id);
    }

    public function create()
    {
        return redirect('/market-management-system/allocations/create.php');
    }

    public function transferForm($id)
    {
        return redirect('/market-management-system/allocations/transfer.php?id=' . $id);
    }
}
