<?php

namespace App\Http\Controllers;

use App\Models\Stall;
use App\Models\Allocation;
use App\Http\Requests\StoreStallRequest;
use App\Http\Requests\UpdateStallRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;

class StallController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $statusFilter = $request->get('status');

        $query = Stall::query()
            ->with('currentAllocation.vendor');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('stall_number', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('section', 'like', "%{$search}%");
            });
        }

        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $stalls = $query->orderBy('stall_number')
            ->paginate(config('app.items_per_page', 10));

        return redirect('/market-management-system/stalls/index.php');
    }

    public function store(StoreStallRequest $request)
    {
        $stall = Stall::create($request->validated());

        AuditService::log('Create', 'Stalls', $stall->stall_id, "Created stall: {$stall->stall_number}");
        session()->flash('success_message', "Stall '{$stall->stall_number}' has been created successfully!");
        return redirect('/market-management-system/stalls/index.php');
    }

    public function update(UpdateStallRequest $request, $id)
    {
        $stall = Stall::findOrFail($id);
        $stall->update($request->validated());

        AuditService::log('Update', 'Stalls', $stall->stall_id, "Updated stall: {$stall->stall_number}");
        session()->flash('success_message', "Stall '{$stall->stall_number}' has been updated!");
        return redirect('/market-management-system/stalls/index.php');
    }

    public function destroy($id)
    {
        if (!auth()->user()->isAdmin()) {
            session()->flash('error_message', 'Permission denied.');
            return redirect('/market-management-system/stalls/index.php');
        }

        $stall = Stall::findOrFail($id);
        $number = $stall->stall_number;

        try {
            $stall->delete();
            AuditService::log('Delete', 'Stalls', $id, "Deleted stall: {$number}");
            session()->flash('success_message', "Stall '{$number}' has been deleted.");
        } catch (\Exception $e) {
            session()->flash('error_message', 'Cannot delete stall. It may have active records.');
        }

        return redirect('/market-management-system/stalls/index.php');
    }

    public function show($id)
    {
        return redirect('/market-management-system/stalls/view.php?id=' . $id);
    }

    public function edit($id)
    {
        return redirect('/market-management-system/stalls/edit.php?id=' . $id);
    }

    public function create()
    {
        return redirect('/market-management-system/stalls/create.php');
    }
}
