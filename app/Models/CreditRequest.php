<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreditRequest extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $table = 'credit_requests';
    protected $primaryKey = 'credit_request_id';

    protected $fillable = [
        'lead_source_id',
        'lead_requirement_id',
        'customer_id',
        'phone',
        'email',
        'credit_amount',
        'is_estimate',
        'status',
        'admin_approved_by',
        'admin_approved_at',
        'admin_remarks',
        'support_approved_by',
        'support_approved_at',
        'support_remarks',
        'support1_approved_by',
        'support1_approved_at',
        'support1_remarks',
        'requested_by',
        'custom_fields',
    ];

    protected $casts = [
        'credit_amount'     => 'decimal:2',
        'is_estimate'       => 'boolean',
        'admin_approved_at' => 'datetime',
        'support_approved_at' => 'datetime',
        'support1_approved_at' => 'datetime',
        'custom_fields'     => 'array',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id', 'lead_id');
    }

    public function leadSource()
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id', 'lead_sources_id');
    }

    public function leadRequirement()
    {
        return $this->belongsTo(LeadRequirement::class, 'lead_requirement_id', 'lead_requirements_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function adminApprover()
    {
        return $this->belongsTo(User::class, 'admin_approved_by', 'id');
    }

    public function supportApprover()
    {
        return $this->belongsTo(User::class, 'support_approved_by', 'id');
    }

    public function support1Approver()
    {
        return $this->belongsTo(User::class, 'support1_approved_by', 'id');
    }

    /**
     * Whether this Credit Request requires extra Support1 approval after Product Manager
     * (configured dynamically on the LeadRequirement record).
     */
    public function requiresSupport1Approval(): bool
    {
        return (bool) ($this->leadRequirement?->requires_support1_approval ?? false);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by', 'id');
    }

    /**
     * Scope credit requests accessible by a specific user (staff-wise data access).
     */
    public function scopeForUser($query, $user)
    {
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        $userId = $user->id;
        $isPm = $user->hasRole(['Product Manager', 'product manager', 'Product-Manager', 'product-manager']);
        $isSupport1 = $user->hasRole(['support1', 'Support1']);
        $isHr = $user->isHr()
            || $user->hasRole(['Accounts HR Manager', 'HR Accounts Manager', 'HR Manager', 'Accounts', 'Accounts Manager'])
            || str_contains(strtolower((string) ($user->designation ?? '')), 'hr')
            || str_contains(strtolower((string) ($user->designation ?? '')), 'account');

        return $query->where(function ($q) use ($userId, $isPm, $isSupport1, $isHr) {
            $q->where('requested_by', $userId);
            if ($isHr) {
                $q->orWhereIn('status', ['Pending Accountant / HR Approval', 'Pending Admin Approval'])
                  ->orWhere('admin_approved_by', $userId);
            }
            if ($isPm) {
                $q->orWhereIn('status', ['Forwarded to Product Manager', 'Forwarded to Support', 'Forwarded to Support1'])
                  ->orWhere('support_approved_by', $userId);
            }
            if ($isSupport1) {
                $q->orWhere('status', 'Forwarded to Support1')
                  ->orWhere('support1_approved_by', $userId);
            }
        });
    }

    protected static function booted(): void
    {
        static::saved(function (CreditRequest $cr) {
            PendingWork::syncForCreditRequest($cr);
        });

        static::updated(function (CreditRequest $cr) {
            try { \App\Services\SmsService::sendForCreditRequestUpdated($cr); } catch (\Throwable $e) {}
        });
    }
}
