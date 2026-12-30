<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoCheckoutAttendanceCommand extends Command
{
    protected $signature = 'attendance:auto-checkout {--date= : Date in Y-m-d format (defaults to today)}';

    protected $description = 'Automatically check out staff who forgot to check out at end of shift';

    public function handle(): int
    {
        $date = $this->option('date') ?: Carbon::today()->toDateString();
        $checkoutTime = Carbon::now()->format('H:i:s');

        $records = Attendance::whereDate('date', $date)
            ->whereNotNull('check_in')
            ->get();

        $updated = 0;
        foreach ($records as $attendance) {
            $sessions = $attendance->sessions_list;
            $changed = false;

            if (!empty($sessions)) {
                $lastIdx = count($sessions) - 1;
                if (empty($sessions[$lastIdx]['check_out'])) {
                    $sessions[$lastIdx]['check_out'] = $checkoutTime;
                    $sessions[$lastIdx]['auto_checkout'] = true;
                    $changed = true;
                }
            } elseif (empty($attendance->check_out)) {
                $changed = true;
            }

            if (!$changed) {
                continue;
            }

            $attendance->sessions = $sessions;
            $attendance->check_out = $checkoutTime;

            // Compute total working hours across sessions or check_in -> check_out
            $totalMinutes = 0;
            if (!empty($sessions)) {
                foreach ($sessions as $s) {
                    if (!empty($s['check_in']) && !empty($s['check_out'])) {
                        $in = Carbon::parse($date . ' ' . $s['check_in']);
                        $out = Carbon::parse($date . ' ' . $s['check_out']);
                        if ($out->greaterThan($in)) {
                            $totalMinutes += $in->diffInMinutes($out);
                        }
                    }
                }
            } elseif (!empty($attendance->check_in)) {
                $in = Carbon::parse($date . ' ' . $attendance->check_in);
                $out = Carbon::parse($date . ' ' . $checkoutTime);
                if ($out->greaterThan($in)) {
                    $totalMinutes = $in->diffInMinutes($out);
                }
            }

            $hrs = intdiv($totalMinutes, 60);
            $mins = $totalMinutes % 60;
            $attendance->working_hours = sprintf('%02d:%02d', $hrs, $mins);
            $attendance->save();
            $updated++;
        }

        $this->info("Auto-checked out {$updated} attendance record(s) for {$date}.");

        return self::SUCCESS;
    }
}
