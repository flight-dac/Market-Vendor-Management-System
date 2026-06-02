<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stall extends Model
{
    protected $table = 'stalls';
    protected $primaryKey = 'stall_id';
    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'stall_number',
        'location',
        'section',
        'size_sqm',
        'monthly_fee',
        'status',
        'description',
    ];

    protected $casts = [
        'size_sqm' => 'decimal:2',
        'monthly_fee' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function allocations()
    {
        return $this->hasMany(Allocation::class, 'stall_id', 'stall_id');
    }

    public function currentAllocation()
    {
        return $this->hasOne(Allocation::class, 'stall_id', 'stall_id')
            ->where('status', 'Active');
    }

    public function currentVendor()
    {
        return $this->hasOneThrough(
            Vendor::class,
            Allocation::class,
            'stall_id',
            'vendor_id',
            'stall_id',
            'vendor_id'
        )->where('allocations.status', 'Active');
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'Available');
    }

    public function scopeByLocation($query, $location)
    {
        return $query->where('location', $location);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'Available';
    }

    public function isOccupied(): bool
    {
        return $this->status === 'Occupied';
    }
}
