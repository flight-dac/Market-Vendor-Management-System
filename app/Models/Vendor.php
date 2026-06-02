<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $table = 'vendors';
    protected $primaryKey = 'vendor_id';
    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'national_id',
        'business_type',
        'business_name',
        'address',
        'registration_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function allocations()
    {
        return $this->hasMany(Allocation::class, 'vendor_id', 'vendor_id');
    }

    public function activeAllocation()
    {
        return $this->hasOne(Allocation::class, 'vendor_id', 'vendor_id')
            ->where('status', 'Active');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'vendor_id', 'vendor_id');
    }

    public function getCurrentStallNumberAttribute()
    {
        $allocation = $this->activeAllocation()->with('stall')->first();
        return $allocation?->stall?->stall_number;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function scopeByBusinessType($query, $type)
    {
        return $query->where('business_type', $type);
    }

    public function getTotalPaidAttribute()
    {
        return (float) $this->payments()->sum('amount');
    }
}
