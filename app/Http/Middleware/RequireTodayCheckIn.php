<?php

namespace App\Http\Middleware;

use App\Models\Attendance;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTodayCheckIn
{
    /**
     * Require non-admin staff to check in today before accessing CRM modules.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() && !$request->headers->has('X-Enforce-CheckIn')) {
            return $next($request);
        }

        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        // Super Admin and Bank Manager / Admin are exempt from check-in lock
        if ($user->isSuperAdmin() || $user->isAdmin() || $user->isBankManager()) {
            return $next($request);
        }

        // Always allow auth, dashboard, attendance, profile, and notifications routes
        if (
            $request->is('admin/dashboard*')
            || $request->is('admin/attendance*')
            || $request->is('admin/profile*')
            || $request->is('admin/notifications*')
            || $request->is('admin/logout')
            || $request->is('api/v1/me')
            || $request->is('api/v1/logout')
            || $request->is('api/v1/staff/*')
            || $request->is('api/v1/attendance*')
            || $request->is('api/v1/notifications*')
        ) {
            return $next($request);
        }

        $hasCheckedInToday = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today()->toDateString())
            ->whereNotNull('check_in')
            ->exists();

        if ($hasCheckedInToday) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'           => false,
                'requires_checkin' => true,
                'message'          => 'Please check in first to access this module.',
            ], 403);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('warning', 'Please Check In first to access CRM modules.');
    }
}
