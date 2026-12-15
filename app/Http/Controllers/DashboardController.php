<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\User;
use App\Models\Branch;
use App\Models\Team;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\LeadRequirement;
use App\Models\LostReason;
use App\Models\Followup;
use App\Models\Attendance;
use App\Models\CallLog;
use Spatie\Permission\Models\Role;

use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user) {
            $data['myTodayAttendance'] = Attendance::where('user_id', $user->id)
                ->whereDate('date', date('Y-m-d'))
                ->first();
        }

        // 1. Unified Summary (Calls, Customers, Leads, Follow-ups) scoped by logged-in user role hierarchy
        $summary = CallLog::getSummaryForUser($user, 'day');
        $data['callsSummary'] = $summary;

        // Customers Module (All-Time user-scoped counts)
        $data['totalcustomers']    = $summary['total_customers'];
        $data['activecustomers']   = $summary['active_customers'];
        $data['inactivecustomers'] = $summary['inactive_customers'];

        // 2. Staff Module (Excluding Admin / Super Admin)
        $data['totalstaff'] = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', [
                'Super Admin',
                'Super-Admin',
                'super admin',
                'super-admin',
                'Admin',
                'admin',
            ]);
        })->count();
        $data['activestaff'] = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', [
                'Super Admin',
                'Super-Admin',
                'super admin',
                'super-admin',
                'Admin',
                'admin',
            ]);
        })->count();

        // 3. Roles Module
        $data['totalroles'] = Role::count();
        $data['totalbranches'] = Branch::where('status', 1)->count();
        $data['totalteams'] = Team::where('status', 1)->count();

        // 4. Leads Module (All-Time user-scoped counts)
        $data['totalleads']    = $summary['total_leads'];
        $data['activeleads']   = $summary['active_leads'];
        $data['inactiveleads'] = $summary['inactive_leads'];

        // 5. Lead Sources Module
        $data['totallead_sources']  = LeadSource::count();
        $data['activelead_sources'] = LeadSource::where('status', 1)->count();

        // 6. Lead Stages Module
        $data['totallead_stages']  = LeadStage::count();
        $data['activelead_stages'] = LeadStage::where('status', 1)->count();

        // 7. Lead Requirements Module
        $data['totallead_requirements']  = LeadRequirement::count();
        $data['activelead_requirements'] = LeadRequirement::where('status', 1)->count();

        // 8. Lost Reasons Module
        $data['totallost_reasons']  = LostReason::count();
        $data['activelost_reasons'] = LostReason::where('status', 1)->count();

        // 9. Followups Module (All-Time user-scoped counts)
        $data['totalfollowups']   = $summary['total_followups'];
        $data['pendingfollowups'] = $summary['pending_followups'];

        // Recent Records
        $data['recentCustomers'] = Customer::forUser($user)->qualifiedForCustomerList()->latest('customer_id')->take(5)->get();
        $data['recentLeads']     = Lead::forUser($user)->with(['customer', 'leadStage', 'assignedUser'])->latest('lead_id')->take(5)->get();

        $data['popularRequirements'] = LeadRequirement::withCount(['leads' => function ($q) use ($user) {
            $q->forUser($user);
        }])
        ->orderBy('leads_count', 'desc')
        ->take(5)
        ->get();

        // 10. Dynamic Sale Closed Chart Data (Default: Monthly)
        $data['saleClosedChart'] = Lead::getSaleClosedChartData($user, 'monthly');

        return view('dashboard', $data);
    }

    /**
     * AJAX endpoint for filtered Dashboard Summary (day, week, month, year, all).
     */
    public function callsSummary(Request $request)
    {
        $user = Auth::user();
        $period = $request->input('period', 'day');
        $data = CallLog::getSummaryForUser($user, $period);

        return response()->json([
            'status' => true,
            'period' => $data['period'],
            'data'   => $data,
        ]);
    }

    /**
     * AJAX endpoint for dynamic Sale Closed Chart Data (weekly, monthly, yearly).
     */
    public function saleClosedChart(Request $request)
    {
        $user = Auth::user();
        $period = $request->input('period', 'monthly');
        $data = Lead::getSaleClosedChartData($user, $period);

        return response()->json([
            'status' => true,
            'period' => $period,
            'data'   => $data,
        ]);
    }
}
