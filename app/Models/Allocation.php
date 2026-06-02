<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Allocation extends Model
{
    protected $table = 'allocations';
    protected $primaryKey = 'allocation_id';
    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'vendor_id',
        'stall_id',
        'assigned_by',
        'allocation_date',
        'start_date',
        'end_date',
        'status',
        'transfer_reason',
        'cancellation_reason',
    ];

    protected $casts = [
        'allocation_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'vendor_id');
    }

    public function stall()
    {
        return $this->belongsTo(Stall::class, 'stall_id', 'stall_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by', 'user_id');
    }

    public function history()
    {
        return $this->hasMany(AllocationHistory::class, 'allocation_id', 'allocation_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'allocation_id', 'allocation_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->where('status', 'Active')
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [now()->startOfDay(), now()->addDays($days)->endOfDay()]);
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    /**
     * Cancel this allocation with a reason.
     * Updates stall to Available and records history within a transaction.
     */
    public function cancel(string $reason): void
    {
        DB::transaction(function () use ($reason) {
            $this->update([
                'status' => 'Cancelled',
                'cancellation_reason' => $reason,
            ]);

            if ($this->stall) {
                $this->stall->update(['status' => 'Available']);
            }

            AllocationHistory::create([
                'allocation_id' => $this->allocation_id,
                'vendor_id' => $this->vendor_id,
                'stall_id' => $this->stall_id,
                'action' => 'Cancelled',
                'reason' => $reason,
                'performed_by' => auth()->id(),
            ]);
        });
    }
}
