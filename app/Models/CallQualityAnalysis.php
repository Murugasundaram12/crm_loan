<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallQualityAnalysis extends Model
{
    protected $table = 'call_quality_analyses';

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';

    public const TIER_QUALITY = 'quality';
    public const TIER_MEDIUM = 'medium';
    public const TIER_FAILED = 'failed';

    protected $fillable = [
        'call_recording_id',
        'user_id',
        'lead_id',
        'dealer_id',
        'customer_id',
        'duration_seconds',
        'status',
        'is_quality_call',
        'quality_tier',
        'quality_score',
        'transcript',
        'ai_summary',
        'recommended_action',
        'error_message',
        'analyzed_at',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'is_quality_call'  => 'boolean',
        'quality_score'    => 'integer',
        'analyzed_at'      => 'datetime',
    ];

    public function recording()
    {
        return $this->belongsTo(CallRecording::class, 'call_recording_id', 'call_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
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

    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        $staffIds = $user->scopedStaffIds();
        if ($staffIds !== null) {
            return $query->whereIn('call_quality_analyses.user_id', $staffIds);
        }

        return $query->where('call_quality_analyses.user_id', $user->id);
    }
}
