<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dealer extends Model
{
    use SoftDeletes, Auditable;

    protected $table = 'dealers';

    public const TYPE_DEALER = 'dealer';
    public const TYPE_PRIME_DEALER = 'prime_dealer';

    protected $fillable = [
        'name',
        'owner_name',
        'mobile',
        'email',
        'city',
        'address',
        'branch_id',
        'dealer_type',
        'is_quality_dealer',
        'monthly_case_target',
        'status',
        'created_by',
    ];

    protected $casts = [
        'status'              => 'integer',
        'monthly_case_target' => 'integer',
        'is_quality_dealer'   => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function leads()
    {
        return $this->hasMany(Lead::class, 'dealer_id', 'id');
    }

    public function callLogs()
    {
        return $this->hasMany(CallLog::class, 'dealer_id', 'id');
    }

    public function callRecordings()
    {
        return $this->hasMany(CallRecording::class, 'dealer_id', 'id');
    }

    public function isPrimeDealer(): bool
    {
        return $this->dealer_type === self::TYPE_PRIME_DEALER;
    }

    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        $branchIds = $user->accessibleBranchIds() ?? [];
        if (!empty($branchIds)) {
            return $query->where(function ($q) use ($branchIds) {
                $q->whereIn('dealers.branch_id', $branchIds)
                  ->orWhereNull('dealers.branch_id');
            });
        }

        return $query;
    }
}
