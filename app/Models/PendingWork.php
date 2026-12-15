<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PendingWork extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pending_works';
    protected $primaryKey = 'pending_id';

    public const STATUS_PENDING = 0;
    public const STATUS_PROCESS = 1;
    public const STATUS_FINISHED = 2;

    protected $fillable = [
        'user_id',
        'date',
        'notes',
        'status',
    ];

    protected $casts = [
        'date'   => 'date:Y-m-d',
        'status' => 'integer',
    ];

    protected $appends = [
        'status_label',
        'status_badge',
    ];

    /**
     * Staff/User relationship.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get human-readable status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PROCESS  => 'In Process',
            self::STATUS_FINISHED => 'Finished',
            default               => 'Pending',
        };
    }

    /**
     * Get badge HTML / class for status.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PROCESS  => '<span class="badge bg-label-info">In Process</span>',
            self::STATUS_FINISHED => '<span class="badge bg-label-success">Finished</span>',
            default               => '<span class="badge bg-label-warning">Pending</span>',
        };
    }

    /**
     * Scope for User: SuperAdmin and Admin can see all, otherwise only their own.
     */
    public function scopeForUser($query, ?User $user = null)
    {
        if (!$user) {
            return $query;
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    /**
     * Auto-create PendingWork for created_by, assigned_by, and sub_assigned_by while DemoProcess is Pending,
     * and mark all of them Finished when DemoProcess status becomes Finished.
     */
    public static function syncForDemoProcess(DemoProcess $dp): void
    {
        $prefix = 'Demo Process #' . $dp->demo_process_id . ' ';
        $isFinished = strtolower(trim((string) ($dp->status ?? 'Pending'))) === 'finished';

        if (!$isFinished) {
            $roleMap = [];
            if (!empty($dp->created_by)) {
                $roleMap[(int) $dp->created_by][] = 'Created By';
            }
            if (!empty($dp->assigned_by)) {
                $roleMap[(int) $dp->assigned_by][] = 'Assigned By';
            }
            if (!empty($dp->sub_assigned_by)) {
                $roleMap[(int) $dp->sub_assigned_by][] = 'Sub Assigned By';
            }

            $activeUserIds = array_keys($roleMap);

            // Finish any open entries for users no longer on this demo process
            self::where('notes', 'like', $prefix . '%')
                ->where('status', '!=', self::STATUS_FINISHED)
                ->when(!empty($activeUserIds), fn ($q) => $q->whereNotIn('user_id', $activeUserIds))
                ->update(['status' => self::STATUS_FINISHED]);

            $customerName = trim((string) ($dp->customer_name ?? 'Customer'));
            foreach ($roleMap as $userId => $roles) {
                $exists = self::where('user_id', $userId)
                    ->where('notes', 'like', $prefix . '%')
                    ->where('status', '!=', self::STATUS_FINISHED)
                    ->exists();

                if (!$exists) {
                    $roleText = implode(' / ', $roles);
                    self::create([
                        'user_id' => $userId,
                        'date'    => now()->toDateString(),
                        'notes'   => $prefix . "({$customerName}) [{$roleText}] - Demo Pending.",
                        'status'  => self::STATUS_PENDING,
                    ]);
                }
            }
        } else {
            self::where('notes', 'like', $prefix . '%')
                ->where('status', '!=', self::STATUS_FINISHED)
                ->update(['status' => self::STATUS_FINISHED]);
        }
    }

    /**
     * Auto-create or finish PendingWork across CreditRequest stages:
     * 1) 'Pending Accountant / HR Approval' -> Pending for HR / Accountant staff
     * 2) 'Forwarded to Product Manager' / 'Approved by Admin & Forwarded to Support Team' -> Finish HR stage & Pending for Product Manager
     * 3) 'Credit Added' / 'Rejected' / others -> Finish all open entries
     */
    public static function syncForCreditRequest(CreditRequest $cr): void
    {
        $prefix = 'Credit Request #' . $cr->credit_request_id . ' ';
        $status = trim((string) $cr->status);
        $statusLower = strtolower($status);
        $customerName = $cr->customer?->name ?? ('Customer #' . $cr->customer_id);
        $amount = number_format((float) $cr->credit_amount, 2);

        if ($status === 'Pending Accountant / HR Approval') {
            self::where('notes', 'like', $prefix . '%Forwarded to Product Manager%')
                ->where('status', '!=', self::STATUS_FINISHED)
                ->update(['status' => self::STATUS_FINISHED]);

            $targetUsers = User::where('status', 1)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(COALESCE(designation, "")) LIKE ?', ['%account%'])
                      ->orWhereRaw('LOWER(COALESCE(designation, "")) LIKE ?', ['%hr%'])
                      ->orWhereHas('roles', function ($rq) {
                          $rq->whereRaw('LOWER(name) LIKE ?', ['%account%'])
                             ->orWhereRaw('LOWER(name) LIKE ?', ['%hr%']);
                      });
                })
                ->get(['id']);

            foreach ($targetUsers as $targetUser) {
                $exists = self::where('user_id', $targetUser->id)
                    ->where('notes', 'like', $prefix . '%Pending Accountant / HR Approval%')
                    ->where('status', '!=', self::STATUS_FINISHED)
                    ->exists();

                if (!$exists) {
                    self::create([
                        'user_id' => $targetUser->id,
                        'date'    => now()->toDateString(),
                        'notes'   => $prefix . "({$customerName} - ₹{$amount}) - Pending Accountant / HR Approval.",
                        'status'  => self::STATUS_PENDING,
                    ]);
                }
            }
        } elseif (
            str_contains($statusLower, 'forwarded to product manager')
            || str_contains($statusLower, 'forwarded to support')
        ) {
            // Finish HR/Accountant stage pending works
            self::where('notes', 'like', $prefix . '%Pending Accountant / HR Approval%')
                ->where('status', '!=', self::STATUS_FINISHED)
                ->update(['status' => self::STATUS_FINISHED]);

            $pmUsers = User::where('status', 1)
                ->where(function ($q) {
                    $q->whereRaw('LOWER(COALESCE(designation, "")) LIKE ?', ['%product manager%'])
                      ->orWhereRaw('LOWER(COALESCE(designation, "")) LIKE ?', ['%product-manager%'])
                      ->orWhereHas('roles', function ($rq) {
                          $rq->whereRaw('LOWER(name) LIKE ?', ['%product manager%'])
                             ->orWhereRaw('LOWER(name) LIKE ?', ['%product-manager%']);
                      });
                })
                ->get(['id']);

            foreach ($pmUsers as $pmUser) {
                $exists = self::where('user_id', $pmUser->id)
                    ->where('notes', 'like', $prefix . '%Forwarded to Product Manager%')
                    ->where('status', '!=', self::STATUS_FINISHED)
                    ->exists();

                if (!$exists) {
                    self::create([
                        'user_id' => $pmUser->id,
                        'date'    => now()->toDateString(),
                        'notes'   => $prefix . "({$customerName} - ₹{$amount}) - Forwarded to Product Manager.",
                        'status'  => self::STATUS_PENDING,
                    ]);
                }
            }
        } else {
            self::where('notes', 'like', $prefix . '%')
                ->where('status', '!=', self::STATUS_FINISHED)
                ->update(['status' => self::STATUS_FINISHED]);
        }
    }
}
