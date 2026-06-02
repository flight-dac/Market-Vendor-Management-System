<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'notification_id';
    public $timestamps = false;

    protected $fillable = [
        'type',
        'title',
        'message',
        'related_module',
        'related_id',
        'is_read',
        'created_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
    ];

    protected $attributes = [
        'is_read' => false,
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeRecent($query, $limit = 5)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }

    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    public static function markAllAsRead(): void
    {
        static::where('is_read', false)->update(['is_read' => true]);
    }

    public static function unreadCount(): int
    {
        return static::where('is_read', false)->count();
    }
}
