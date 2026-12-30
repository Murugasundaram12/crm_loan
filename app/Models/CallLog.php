<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CallLog extends Model
{
    use HasFactory;

    protected $table = 'call_logs';
    protected $primaryKey = 'call_id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'lead_id',
        'dealer_id',
        'customer_id',
        'customer_code',
        'customer_name',
        'followup_id',
        'followup_code',
        'followup_date',
        'user_id',
        'to_user_id',
        'phone',
        'call_type',
        'call_category',
        'call_source',
        'duration',
        'call_start_time',
        'call_end_time',
        'call_status',
        'notes',
        'recording_id',
        'recording_file',
        'created_at',
    ];

    protected $casts = [
        'call_start_time' => 'datetime',
        'call_end_time'   => 'datetime',
        'followup_date'   => 'date',
        'created_at'      => 'datetime',
    ];

    protected $appends = [
        'recording_url',
    ];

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

    public function followup()
    {
        return $this->belongsTo(Followup::class, 'followup_id', 'followups_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id', 'id');
    }

    public function recording()
    {
        return $this->belongsTo(CallRecording::class, 'recording_id', 'call_id');
    }

    public function getRecordingUrlAttribute(): ?string
    {
        $file = $this->recording_file ?? $this->recording?->recording_file;
        if (empty($file)) {
            return null;
        }

        return get_media_url($file);
    }

    /**
     * Staff can access only call logs they created; admins can access all call logs.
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
            return $query->whereIn('call_logs.user_id', $staffIds);
        }

        return $query->where('call_logs.user_id', $user->id);
    }

    /**
     * Parse raw duration string (MM:SS, HH:MM:SS, or seconds integer) into integer seconds.
     */
    public static function parseDurationToSeconds($duration): int
    {
        if (empty($duration)) {
            return 0;
        }
        if (is_numeric($duration)) {
            return (int)$duration;
        }
        $parts = explode(':', trim((string)$duration));
        if (count($parts) === 2) {
            return ((int)$parts[0] * 60) + (int)$parts[1];
        } elseif (count($parts) === 3) {
            return ((int)$parts[0] * 3600) + ((int)$parts[1] * 60) + (int)$parts[2];
        }
        return 0;
    }

    /**
     * Format duration seconds to human-readable string (e.g. "01h 15m 20s" or "02m 45s").
     */
    public static function formatSecondsToHuman(int $seconds): string
    {
        if ($seconds <= 0) {
            return '00m 00s';
        }
        $h = floor($seconds / 3600);
        $m = floor(($seconds % 3600) / 60);
        $s = $seconds % 60;
        if ($h > 0) {
            return sprintf('%02dh %02dm %02ds', $h, $m, $s);
        }
        return sprintf('%02dm %02ds', $m, $s);
    }

    /**
     * Resolve period identifier, date range boundaries, and human label.
     */
    private static function resolveSummaryPeriod(string $period): array
    {
        $period = strtolower(trim($period));
        $now = Carbon::now();

        switch ($period) {
            case 'all':
            case 'all_time':
                return [
                    'period' => 'all',
                    'start'  => null,
                    'end'    => null,
                    'label'  => 'All Time',
                ];
            case 'week':
            case 'weekly':
                $start = $now->copy()->startOfWeek();
                $end = $now->copy()->endOfWeek();
                return [
                    'period' => 'week',
                    'start'  => $start,
                    'end'    => $end,
                    'label'  => 'This Week (' . $start->format('d M') . ' - ' . $end->format('d M') . ')',
                ];
            case 'month':
            case 'monthly':
                return [
                    'period' => 'month',
                    'start'  => $now->copy()->startOfMonth(),
                    'end'    => $now->copy()->endOfMonth(),
                    'label'  => 'This Month (' . $now->format('F Y') . ')',
                ];
            case 'year':
            case 'yearly':
                return [
                    'period' => 'year',
                    'start'  => $now->copy()->startOfYear(),
                    'end'    => $now->copy()->endOfYear(),
                    'label'  => 'This Year (' . $now->format('Y') . ')',
                ];
            case 'day':
            case 'today':
            case 'daily':
            default:
                return [
                    'period' => 'day',
                    'start'  => Carbon::today()->startOfDay(),
                    'end'    => Carbon::today()->endOfDay(),
                    'label'  => 'Today (' . Carbon::today()->format('d M Y') . ')',
                ];
        }
    }

    /**
     * Count total, active, and inactive records for a status-based query.
     */
    private static function countActiveBreakdown($baseQuery): array
    {
        $total = (clone $baseQuery)->count();
        $active = (clone $baseQuery)->where('status', 1)->count();
        $inactive = (clone $baseQuery)->where('status', 0)->count();

        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Count total, pending, and completed follow-up records for a query.
     */
    private static function countFollowupBreakdown($baseQuery): array
    {
        $total = (clone $baseQuery)->count();
        $pending = (clone $baseQuery)->where(function ($q) {
            $q->where('followup_status', 'pending')
              ->orWhere('followup_status', 'Pending')
              ->orWhereNull('followup_status');
        })->count();
        $completed = (clone $baseQuery)->whereIn('followup_status', ['completed', 'Completed'])->count();

        return [
            'total'     => $total,
            'pending'   => $pending,
            'completed' => $completed,
        ];
    }

    /**
     * Retrieve Total Calls, Customers, Leads, and Follow-ups summary for a user
     * filtered by period ('day', 'week', 'month', 'year', 'all') alongside all-time counts.
     */
    public static function getSummaryForUser($user, string $period = 'day'): array
    {
        $range = self::resolveSummaryPeriod($period);
        $period = $range['period'];
        $start = $range['start'];
        $end = $range['end'];
        $label = $range['label'];

        // 1. Call Logs (User-scoped, All-Time + Period-filtered)
        $allCallsBase = self::forUser($user);
        $allTimeTotalCalls = (clone $allCallsBase)->count();

        $periodCallsQuery = clone $allCallsBase;
        if ($start && $end) {
            $periodCallsQuery->where(function ($q) use ($start, $end) {
                $q->whereBetween('call_start_time', [$start, $end])
                  ->orWhere(function ($sub) use ($start, $end) {
                      $sub->whereNull('call_start_time')
                          ->whereBetween('created_at', [$start, $end]);
                  });
            });
        }

        $calls = $periodCallsQuery->get(['call_id', 'call_status', 'call_type', 'duration', 'created_at', 'call_start_time']);
        $totalCalls = $calls->count();
        $answered = 0;
        $missed = 0;
        $busy = 0;
        $totalSeconds = 0;
        $incoming = 0;
        $outgoing = 0;

        foreach ($calls as $c) {
            $st = strtolower(trim((string)$c->call_status));
            if (str_contains($st, 'answer')) {
                $answered++;
            } elseif (str_contains($st, 'busy')) {
                $busy++;
            } else {
                $missed++;
            }

            $type = strtolower(trim((string)$c->call_type));
            if (str_contains($type, 'in')) {
                $incoming++;
            } else {
                $outgoing++;
            }

            $totalSeconds += self::parseDurationToSeconds($c->duration);
        }

        $avgSeconds = $totalCalls > 0 ? (int)round($totalSeconds / $totalCalls) : 0;
        $answerRate = $totalCalls > 0 ? round(($answered / $totalCalls) * 100, 1) : 0;

        // 2. Customers (User-scoped, All-Time + Period-filtered)
        $allCustomersQuery = Customer::forUser($user)->qualifiedForCustomerList();
        $allCustCounts = self::countActiveBreakdown($allCustomersQuery);
        $periodCustomersQuery = (clone $allCustomersQuery);
        if ($start && $end) {
            $periodCustomersQuery->whereBetween('customers.created_at', [$start, $end]);
        }
        $periodCustCounts = ($start && $end) ? self::countActiveBreakdown($periodCustomersQuery) : $allCustCounts;

        // 3. Leads (User-scoped, All-Time + Period-filtered)
        $allLeadsQuery = Lead::forUser($user);
        $allLeadCounts = self::countActiveBreakdown($allLeadsQuery);
        $periodLeadsQuery = (clone $allLeadsQuery);
        if ($start && $end) {
            $periodLeadsQuery->whereBetween('leads.created_at', [$start, $end]);
        }
        $periodLeadCounts = ($start && $end) ? self::countActiveBreakdown($periodLeadsQuery) : $allLeadCounts;

        // 4. Follow-ups (User-scoped, All-Time + Period-filtered)
        $allFollowupsQuery = Followup::forUser($user);
        $allFuCounts = self::countFollowupBreakdown($allFollowupsQuery);
        $periodFollowupsQuery = (clone $allFollowupsQuery);
        if ($start && $end) {
            $startDate = $start->toDateString();
            $endDate = $end->toDateString();
            $periodFollowupsQuery->where(function ($q) use ($startDate, $endDate, $start, $end) {
                $q->where(function ($dq) use ($startDate, $endDate) {
                    $dq->whereDate('next_followup_date', '>=', $startDate)
                       ->whereDate('next_followup_date', '<=', $endDate);
                })->orWhere(function ($sub) use ($start, $end) {
                    $sub->whereNull('next_followup_date')
                        ->whereBetween('followups.created_at', [$start, $end]);
                });
            });
        }
        $periodFuCounts = ($start && $end) ? self::countFollowupBreakdown($periodFollowupsQuery) : $allFuCounts;

        return [
            'period'                    => $period,
            'period_label'              => $label,
            'start_date'                => $start ? $start->toDateTimeString() : null,
            'end_date'                  => $end ? $end->toDateTimeString() : null,

            // Calls
            'total_calls'               => $totalCalls,
            'all_time_total_calls'      => $allTimeTotalCalls,
            'answered_calls'            => $answered,
            'missed_calls'              => $missed,
            'busy_calls'                => $busy,
            'incoming_calls'            => $incoming,
            'outgoing_calls'            => $outgoing,
            'answer_rate'               => $answerRate,
            'total_duration_seconds'    => $totalSeconds,
            'total_duration_formatted'  => self::formatSecondsToHuman($totalSeconds),
            'avg_duration_seconds'      => $avgSeconds,
            'avg_duration_formatted'    => self::formatSecondsToHuman($avgSeconds),

            // Customers (All-Time + Period-filtered)
            'total_customers'           => $allCustCounts['total'],
            'active_customers'          => $allCustCounts['active'],
            'inactive_customers'        => $allCustCounts['inactive'],
            'period_customers'          => $periodCustCounts['total'],
            'period_active_customers'   => $periodCustCounts['active'],
            'period_inactive_customers' => $periodCustCounts['inactive'],

            // Leads (All-Time + Period-filtered)
            'total_leads'               => $allLeadCounts['total'],
            'active_leads'              => $allLeadCounts['active'],
            'inactive_leads'            => $allLeadCounts['inactive'],
            'period_leads'              => $periodLeadCounts['total'],
            'period_active_leads'       => $periodLeadCounts['active'],
            'period_inactive_leads'     => $periodLeadCounts['inactive'],

            // Follow-ups (All-Time + Period-filtered)
            'total_followups'           => $allFuCounts['total'],
            'pending_followups'         => $allFuCounts['pending'],
            'completed_followups'       => $allFuCounts['completed'],
            'period_followups'          => $periodFuCounts['total'],
            'period_pending_followups'  => $periodFuCounts['pending'],
            'period_completed_followups'=> $periodFuCounts['completed'],
        ];
    }

    protected static function booted(): void
    {
        static::created(function (CallLog $callLog) {
            try {
                \App\Services\SmsService::sendCallOutcomeSms($callLog);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Missed call SMS trigger error: ' . $e->getMessage());
            }
        });
    }
}
