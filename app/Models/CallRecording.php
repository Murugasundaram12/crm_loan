<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CallRecording extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'call_recordings';
    protected $primaryKey = 'call_id';

    protected $fillable = [
        'lead_id',
        'dealer_id',
        'customer_id',
        'recording_file',
        'duration',
        'created_by',
    ];

    protected $appends = [
        'recording_url',
    ];

    public function getRecordingUrlAttribute(): ?string
    {
        if (empty($this->recording_file)) {
            return null;
        }

        return get_media_url($this->recording_file);
    }

    protected static function booted()
    {
        static::deleting(function ($recording) {
            if (!empty($recording->recording_file)) {
                delete_file($recording->recording_file);
            }
        });
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id', 'lead_id');
    }

    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function qualityAnalysis()
    {
        return $this->hasOne(CallQualityAnalysis::class, 'call_recording_id', 'call_id');
    }

    /**
     * Scope call recordings accessible by a specific user (staff-wise data access).
     */
    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isBranchManager() || $user->isTeamLeader()) {
            $staffIds = $user->scopedStaffIds() ?? [(int) $user->id];
            return $query->where(function ($q) use ($staffIds) {
                $q->whereIn('created_by', $staffIds)
                    ->orWhereHas('lead', function ($lq) use ($staffIds) {
                        $lq->whereIn('assigned_to', $staffIds)
                            ->orWhereIn('created_by', $staffIds);
                    });
            });
        }

        $userId = $user->id;

        return $query->where(function ($q) use ($userId) {
            $q->where('created_by', $userId)
                ->orWhereHas('lead', function ($lq) use ($userId) {
                    $lq->where('assigned_to', $userId)
                        ->orWhere('created_by', $userId);
                });
        });
    }
}
