<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AllocationHistory extends Model
{
    protected $table = 'allocation_history';
    protected $primaryKey = 'history_id';
    public $timestamps = false;

    protected $fillable = [
        'allocation_id',
        'vendor_id',
        'stall_id',
        'action',
        'previous_stall_id',
        'new_stall_id',
        'reason',
        'performed_by',
        'action_date',
    ];

    protected $casts = [
        'action_date' => 'datetime',
    ];

    public function allocation()
    {
        return $this->belongsTo(Allocation::class, 'allocation_id', 'allocation_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'vendor_id');
    }

    public function stall()
    {
        return $this->belongsTo(Stall::class, 'stall_id', 'stall_id');
    }

    public function performedBy()
    {
        return $this->belongsTo(User::class, 'performed_by', 'user_id');
    }
}
