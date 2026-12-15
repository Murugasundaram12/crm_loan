<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Followup extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $table = 'followups';
    protected $primaryKey = 'followups_id';

    protected $fillable = [
        'customer_id',
        'lead_id',
        'followup_type',
        'duration',
        'remarks',
        'next_followup_date',
        'followup_status',
        'forward_to',
        'created_by',
        'custom_fields',
    ];

    protected $casts = [
        'custom_fields' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id', 'lead_id');
    }

    public function forwardToUser()
    {
        return $this->belongsTo(User::class, 'forward_to', 'id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function reassignments()
    {
        return $this->hasMany(FollowupReassignment::class, 'followup_id', 'followups_id');
    }

    /**
     * Staff can access only follow-ups they created; admins can access all follow-ups.
     */
    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where('followups.created_by', $user->id);
    }

    protected static function booted(): void
    {
        static::created(function (Followup $fu) {
            try { \App\Services\SmsService::sendForFollowupCreated($fu); } catch (\Throwable $e) {}
        });
    }
}
