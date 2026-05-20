<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    // Notification types — used as constants so callers don't pass raw strings
    const TYPE_BILL_PUBLISHED = 'bill_published';
    const TYPE_AMENDMENT_SUBMITTED = 'amendment_submitted';
    const TYPE_PROPOSAL_SUBMITTED = 'proposal_submitted';
    const TYPE_AMENDMENT_SUPPORTED = 'amendment_supported';
    const TYPE_PROPOSAL_SUPPORTED = 'proposal_supported';
    const TYPE_VOTE_RECORDED = 'vote_recorded';
    const TYPE_SYSTEM = 'system';

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'data',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    public function scopeRead(Builder $query): Builder
    {
        return $query->where('is_read', true);
    }

    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }
}
