<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Http\Requests\StoreVendorRequest;
use App\Http\Requests\UpdateVendorRequest;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $statusFilter = $request->get('status');

        $query = Vendor::query()->withCount(['allocations', 'payments']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('business_name', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('business_type', 'like', "%{$search}%");
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $vendors = $query->orderBy('created_at', 'desc')
            ->paginate(config('app.items_per_page', 10));

        return redirect('/market-management-system/vendors/index.php');
    }

    public function store(StoreVendorRequest $request)
    {
        $vendor = Vendor::create([
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'email' => $request->email,
            'national_id' => $request->national_id,
            'business_type' => $request->business_type,
            'business_name' => $request->business_name,
            'address' => $request->address,
            'notes' => $request->notes,
            'created_by' => auth()->id(),
        ]);

        AuditService::log('Create', 'Vendors', $vendor->vendor_id, "Created vendor: {$vendor->full_name}");
        NotificationService::create(
            'new_vendor',
            'New Vendor Registered',
            "{$vendor->full_name} has been registered as a new vendor.",
            'vendors',
            $vendor->vendor_id
        );

        session()->flash('success_message', "Vendor '{$vendor->full_name}' has been registered successfully!");
        return redirect('/market-management-system/vendors/index.php');
    }

    public function update(UpdateVendorRequest $request, $id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->update($request->validated());

        AuditService::log('Update', 'Vendors', $vendor->vendor_id, "Updated vendor: {$vendor->full_name}");
        session()->flash('success_message', "Vendor '{$vendor->full_name}' has been updated successfully!");
        return redirect('/market-management-system/vendors/index.php');
    }

    public function destroy($id)
    {
        if (!auth()->user()->isAdmin()) {
            session()->flash('error_message', 'You do not have permission to delete vendors.');
            return redirect('/market-management-system/vendors/index.php');
        }

        $vendor = Vendor::findOrFail($id);
        $name = $vendor->full_name;

        try {
            $vendor->delete();
            AuditService::log('Delete', 'Vendors', $id, "Deleted vendor: {$name}");
            session()->flash('success_message', "Vendor '{$name}' has been deleted successfully.");
        } catch (\Exception $e) {
            session()->flash('error_message', 'Could not delete vendor. They may have active records.');
        }

        return redirect('/market-management-system/vendors/index.php');
    }

    public function show($id)
    {
        $vendor = Vendor::with(['allocations.stall', 'payments.recordedBy'])->findOrFail($id);
        return redirect('/market-management-system/vendors/view.php?id=' . $id);
    }

    public function edit($id)
    {
        return redirect('/market-management-system/vendors/edit.php?id=' . $id);
    }

    public function create()
    {
        return redirect('/market-management-system/vendors/create.php');
    }
}
