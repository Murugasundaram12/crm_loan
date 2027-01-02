<?php

use App\Http\Controllers\Api\StaffAuthController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\LeadApiController;
use App\Http\Controllers\Api\FollowupApiController;
use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\CallLogApiController;
use App\Http\Controllers\Api\CallRecordingApiController;
use App\Http\Controllers\Api\LeadDocumentApiController;
use App\Http\Controllers\Api\DemoProcessApiController;
use App\Http\Controllers\Api\CreditRequestApiController;
use App\Http\Controllers\Api\LeaveApiController;
use App\Http\Controllers\Api\SalaryApiController;
use App\Http\Controllers\Api\PendingWorkApiController;
use App\Http\Controllers\Api\DailyLearningApiController;
use App\Http\Controllers\Api\ExtraWorkApiController;
use App\Http\Controllers\Api\CommitmentApiController;
use App\Http\Controllers\Api\ProposalApiController;
use App\Http\Controllers\Api\BranchApiController;
use App\Http\Controllers\Api\TeamApiController;
use App\Http\Controllers\Api\SaleClosedApiController;
use App\Http\Controllers\Api\CoordinationApiController;
use App\Http\Controllers\NotificationController;

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('staff/login', [StaffAuthController::class, 'login']);
    Route::get('general-settings', [StaffAuthController::class, 'generalSettings']);

    Route::middleware(['auth:sanctum', \App\Http\Middleware\RequireTodayCheckIn::class])->group(function () {
        Route::get('me', [StaffAuthController::class, 'me']);
        Route::get('staff/menus', [StaffAuthController::class, 'menuAccess']);
        Route::get('staff/menu-access', [StaffAuthController::class, 'menuAccess']);
        Route::post('logout', [StaffAuthController::class, 'logout']);
        Route::get('staff/call-checkout-status', [StaffAuthController::class, 'callCheckOutStatus']);
        Route::get('staff/call-logout-status', [StaffAuthController::class, 'callLogoutStatus']);
        Route::post('update-fcm-token', [StaffAuthController::class, 'updateFcmToken']);
        Route::post('staff/fcm-token', [StaffAuthController::class, 'updateFcmToken']);

        // Mobile App Branch & Team Management
        Route::get('branches', [BranchApiController::class, 'index']);
        Route::post('branches', [BranchApiController::class, 'store']);
        Route::get('branches/{id}', [BranchApiController::class, 'show']);
        Route::post('branches/{id}', [BranchApiController::class, 'update']);
        Route::put('branches/{id}', [BranchApiController::class, 'update']);
        Route::patch('branches/{id}', [BranchApiController::class, 'update']);
        Route::delete('branches/{id}', [BranchApiController::class, 'destroy']);
        Route::post('branches/{id}/change-status', [BranchApiController::class, 'changeStatus']);

        Route::get('teams', [TeamApiController::class, 'index']);
        Route::post('teams', [TeamApiController::class, 'store']);
        Route::get('teams/by-branch/{branchId}', [TeamApiController::class, 'getByBranch']);
        Route::get('teams/{id}', [TeamApiController::class, 'show']);
        Route::post('teams/{id}', [TeamApiController::class, 'update']);
        Route::put('teams/{id}', [TeamApiController::class, 'update']);
        Route::patch('teams/{id}', [TeamApiController::class, 'update']);
        Route::delete('teams/{id}', [TeamApiController::class, 'destroy']);
        Route::post('teams/{id}/change-status', [TeamApiController::class, 'changeStatus']);

        Route::get('customers/search', [CustomerApiController::class, 'search']);

        if (!config('app.bank_loan_crm', true)) {
            // Mobile App Credit Request Management & Additional Custom Fields
            Route::get('credit-requests/form-data', [CreditRequestApiController::class, 'getFormData']);
            Route::get('credit-requests', [CreditRequestApiController::class, 'index']);
            Route::post('credit-requests', [CreditRequestApiController::class, 'store']);
            Route::post('credit-request', [CreditRequestApiController::class, 'store']);
            Route::get('credit-requests/edit/{id}', [CreditRequestApiController::class, 'edit']);
            Route::get('credit-requests/{id}', [CreditRequestApiController::class, 'show']);
            Route::match(['post', 'put', 'patch'], 'credit-requests/update/{id}', [CreditRequestApiController::class, 'update']);
            Route::match(['put', 'patch'], 'credit-requests/{id}', [CreditRequestApiController::class, 'update']);
            Route::delete('credit-requests/{id}', [CreditRequestApiController::class, 'destroy']);
            Route::delete('credit-requests/delete/{id}', [CreditRequestApiController::class, 'destroy']);
            Route::post('credit-requests/approve-admin/{id}', [CreditRequestApiController::class, 'approveAdmin']);
            Route::post('credit-requests/approve-support/{id}', [CreditRequestApiController::class, 'approveSupport']);
            Route::post('credit-requests/reject/{id}', [CreditRequestApiController::class, 'reject']);
            Route::post('credit-requests/change-status/{id}', [CreditRequestApiController::class, 'changeStatus']);
        }

        // Mobile App Customer Management & Additional Custom Fields
        Route::get('customers/form-data', [CustomerApiController::class, 'getFormData']);
        Route::get('customers/users', [CustomerApiController::class, 'getUsers']);
        Route::get('customers', [CustomerApiController::class, 'index']);
        Route::post('customers', [CustomerApiController::class, 'store']);
        Route::get('customers/edit/{id}', [CustomerApiController::class, 'edit']);
        Route::get('customers/{id}', [CustomerApiController::class, 'show']);
        Route::post('customers/update/{id}', [CustomerApiController::class, 'update']);
        Route::delete('customers/delete/{id}', [CustomerApiController::class, 'destroy']);
        Route::post('customers/change-status/{id}', [CustomerApiController::class, 'changeStatus']);

        // Mobile App Dealers & Prime Dealers
        Route::get('dealers/dropdown', [\App\Http\Controllers\Api\DealerApiController::class, 'dropdown']);
        Route::get('dealers', [\App\Http\Controllers\Api\DealerApiController::class, 'index']);
        Route::post('dealers', [\App\Http\Controllers\Api\DealerApiController::class, 'store']);
        Route::post('dealers/{id}/toggle-prime', [\App\Http\Controllers\Api\DealerApiController::class, 'togglePrime']);
        Route::post('dealers/{id}/toggle-quality', [\App\Http\Controllers\Api\DealerApiController::class, 'toggleQuality']);
        Route::get('finance-banks', function () {
            $banks = \Illuminate\Support\Facades\Schema::hasTable('finance_banks')
                ? \App\Models\FinanceBank::where('status', 1)->orderBy('name')->get(['id', 'name'])
                : collect();
            return response()->json(['status' => true, 'data' => $banks]);
        });

        if (!config('app.bank_loan_crm', true)) {
            // Mobile App Proposal Management
            Route::get('proposals/form-data', [ProposalApiController::class, 'getFormData']);
            Route::get('proposals/requirement-prices', [ProposalApiController::class, 'getRequirementPrices']);
            Route::get('lead-requirements/{id}/prices', [ProposalApiController::class, 'getRequirementPrices']);
            Route::get('proposals/search', [ProposalApiController::class, 'search']);
            Route::get('proposals', [ProposalApiController::class, 'index']);
            Route::post('proposals', [ProposalApiController::class, 'store']);
            Route::get('proposals/edit/{id}', [ProposalApiController::class, 'edit']);
            Route::get('proposals/{id}', [ProposalApiController::class, 'show']);
            Route::post('proposals/update/{id}', [ProposalApiController::class, 'update']);
            Route::delete('proposals/{id}', [ProposalApiController::class, 'destroy']);
            Route::delete('proposals/delete/{id}', [ProposalApiController::class, 'destroy']);
            Route::post('proposals/change-status/{id}', [ProposalApiController::class, 'changeStatus']);
            Route::get('proposals/{id}/pdf', [ProposalApiController::class, 'exportPdf']);
            Route::get('proposals/pdf/{id}', [ProposalApiController::class, 'exportPdf']);
        }

        // Mobile App Lead Management & Additional Custom Fields
        Route::get('leads/form-data', [LeadApiController::class, 'getFormData']);
        Route::get('leads', [LeadApiController::class, 'index']);
        Route::post('leads', [LeadApiController::class, 'store']);
        Route::get('leads/edit/{id}', [LeadApiController::class, 'edit']);
        Route::get('leads/{id}', [LeadApiController::class, 'show']);
        Route::post('leads/update/{id}', [LeadApiController::class, 'update']);
        Route::post('leads/{id}/stage', [LeadApiController::class, 'updateStage']);
        Route::post('leads/{id}/toggle-quality', [LeadApiController::class, 'toggleQuality']);
        Route::delete('leads/delete/{id}', [LeadApiController::class, 'destroy']);
        Route::post('leads/change-status/{id}', [LeadApiController::class, 'changeStatus']);

        // Lead Documents API
        Route::get('lead-documents', [LeadDocumentApiController::class, 'index']);
        Route::post('lead-documents', [LeadDocumentApiController::class, 'store']);
        Route::get('lead-documents/{id}', [LeadDocumentApiController::class, 'show']);
        Route::get('lead-documents/{id}/download', [LeadDocumentApiController::class, 'download']);

        if (!config('app.bank_loan_crm', true)) {
            // Mobile App Sale Closed Report & Period Filters (Daily, Monthly, Yearly, Custom)
            Route::get('reports/sale-closed', [SaleClosedApiController::class, 'report']);
            Route::get('reports/sale-closed/filters', [SaleClosedApiController::class, 'getFilterOptions']);
            Route::get('reports/sale-closed/chart', [SaleClosedApiController::class, 'chartData']);
            Route::get('sale-closed/report', [SaleClosedApiController::class, 'report']);
            Route::get('sale-closed/filters', [SaleClosedApiController::class, 'getFilterOptions']);
            Route::get('dashboard/sale-closed-chart', [SaleClosedApiController::class, 'chartData']);
        }

        // Mobile App Follow-up Management & Additional Custom Fields
        Route::get('followups/form-data', [FollowupApiController::class, 'getFormData']);
        Route::get('followups/today-reminders', [FollowupApiController::class, 'getTodayReminders']);
        Route::get('followups/history', [FollowupApiController::class, 'history']);
        Route::get('followups', [FollowupApiController::class, 'index']);
        Route::post('followups', [FollowupApiController::class, 'store']);
        Route::get('followups/edit/{id}', [FollowupApiController::class, 'edit']);
        Route::get('followups/{id}', [FollowupApiController::class, 'show']);
        Route::post('followups/update/{id}', [FollowupApiController::class, 'update']);
        Route::delete('followups/delete/{id}', [FollowupApiController::class, 'destroy']);
        Route::post('followups/change-status/{id}', [FollowupApiController::class, 'changeStatus']);

        // Mobile App Attendance Management (Check-in, Check-out, Today Status, History)
        Route::get('attendance/today', [AttendanceApiController::class, 'todayStatus']);
        Route::post('attendance/check-in', [AttendanceApiController::class, 'checkIn']);
        Route::post('attendance/check-out', [AttendanceApiController::class, 'checkOut']);
        Route::get('attendance/history', [AttendanceApiController::class, 'history']);

        // Mobile App Call Log & Call Recording Management
        Route::get('dashboard/total-calls', [CallLogApiController::class, 'totalCallsSummary']);
        Route::get('dashboard/summary', [CallLogApiController::class, 'totalCallsSummary']);
        Route::get('calls/summary', [CallLogApiController::class, 'totalCallsSummary']);
        Route::get('call-report/pdf', [CallLogApiController::class, 'exportPdf']);
        Route::get('call-report', [CallLogApiController::class, 'report']);
        Route::get('call-logs/staff-directory', [CallLogApiController::class, 'staffDirectory']);
        Route::get('call-logs', [CallLogApiController::class, 'index']);
        Route::post('call-logs', [CallLogApiController::class, 'store']);
        Route::get('call-logs/{id}', [CallLogApiController::class, 'show']);
        Route::get('call-recordings', [CallRecordingApiController::class, 'index']);
        Route::get('call-recordings/{id}/play', [CallRecordingApiController::class, 'play']);
        Route::post('call-recordings', [CallLogApiController::class, 'store']);

        if (!config('app.bank_loan_crm', true)) {
            // Mobile App Demo Process Management
            Route::get('demo-processes/form-data', [DemoProcessApiController::class, 'getFormData']);
            Route::get('demo-processes', [DemoProcessApiController::class, 'index']);
            Route::post('demo-processes', [DemoProcessApiController::class, 'store']);
            Route::get('demo-processes/edit/{id}', [DemoProcessApiController::class, 'edit']);
            Route::get('demo-processes/{id}', [DemoProcessApiController::class, 'show']);
            Route::post('demo-processes/update/{id}', [DemoProcessApiController::class, 'update']);
            Route::put('demo-processes/{id}', [DemoProcessApiController::class, 'update']);
            Route::delete('demo-processes/delete/{id}', [DemoProcessApiController::class, 'destroy']);
            Route::post('demo-processes/change-status/{id}', [DemoProcessApiController::class, 'changeStatus']);
        }

        // Mobile App Leave Request Management
        Route::get('leave-requests/form-data', [LeaveApiController::class, 'getFormData']);
        Route::get('leave-requests', [LeaveApiController::class, 'index']);
        Route::post('leave-requests', [LeaveApiController::class, 'store']);
        Route::get('leave-requests/{id}', [LeaveApiController::class, 'show']);
        Route::post('leave-requests/approve/{id}', [LeaveApiController::class, 'approve']);
        Route::post('leave-requests/reject/{id}', [LeaveApiController::class, 'reject']);
        Route::delete('leave-requests/delete/{id}', [LeaveApiController::class, 'destroy']);

        // Mobile App Notifications
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/mark-as-read/{id}', [NotificationController::class, 'markAsRead']);
        Route::post('notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead']);

        // Mobile App Salary Management (Next Salary Details & Salary History List)
        Route::get('salary/next-details', [SalaryApiController::class, 'nextSalaryDetails']);
        Route::get('salary/list', [SalaryApiController::class, 'salaryList']);

        if (!config('app.bank_loan_crm', true)) {
            // 1. Pending Work Management
            Route::get('pending-works', [PendingWorkApiController::class, 'index']);
            Route::get('pending-work', [PendingWorkApiController::class, 'index']);
            Route::post('pending-works', [PendingWorkApiController::class, 'store']);
            Route::post('pending-work', [PendingWorkApiController::class, 'store']);
            Route::get('pending-works/{id}', [PendingWorkApiController::class, 'show']);
            Route::post('pending-works/update/{id}', [PendingWorkApiController::class, 'update']);
            Route::post('pending-works/change-status/{id}', [PendingWorkApiController::class, 'changeStatus']);
            Route::delete('pending-works/{id}', [PendingWorkApiController::class, 'destroy']);
            Route::delete('pending-works/delete/{id}', [PendingWorkApiController::class, 'destroy']);

            // 2. Daily Learning Management
            Route::get('daily-learnings', [DailyLearningApiController::class, 'index']);
            Route::get('daily-learning', [DailyLearningApiController::class, 'index']);
            Route::post('daily-learnings', [DailyLearningApiController::class, 'store']);
            Route::post('daily-learning', [DailyLearningApiController::class, 'store']);
            Route::get('daily-learnings/{id}', [DailyLearningApiController::class, 'show']);
            Route::post('daily-learnings/update/{id}', [DailyLearningApiController::class, 'update']);
            Route::delete('daily-learnings/{id}', [DailyLearningApiController::class, 'destroy']);
            Route::delete('daily-learnings/delete/{id}', [DailyLearningApiController::class, 'destroy']);

            // Extra Work Management
            Route::get('extra-works', [ExtraWorkApiController::class, 'index']);
            Route::post('extra-works', [ExtraWorkApiController::class, 'store']);
            Route::get('extra-works/{id}', [ExtraWorkApiController::class, 'show']);
            Route::post('extra-works/update/{id}', [ExtraWorkApiController::class, 'update']);
            Route::put('extra-works/{id}', [ExtraWorkApiController::class, 'update']);
            Route::patch('extra-works/{id}', [ExtraWorkApiController::class, 'update']);
            Route::delete('extra-works/{id}', [ExtraWorkApiController::class, 'destroy']);

            // 3. Commitment Management
            Route::get('commitments', [CommitmentApiController::class, 'index']);
            Route::get('commitment', [CommitmentApiController::class, 'index']);
            Route::post('commitments', [CommitmentApiController::class, 'store']);
            Route::post('commitment', [CommitmentApiController::class, 'store']);
            Route::get('commitments/{id}', [CommitmentApiController::class, 'show']);
            Route::post('commitments/update/{id}', [CommitmentApiController::class, 'update']);
            Route::delete('commitments/{id}', [CommitmentApiController::class, 'destroy']);
            Route::delete('commitments/delete/{id}', [CommitmentApiController::class, 'destroy']);

            // 4. Coordination Management
            Route::get('coordinations/form-data', [CoordinationApiController::class, 'getFormData']);
            Route::get('coordinations', [CoordinationApiController::class, 'index']);
            Route::post('coordinations', [CoordinationApiController::class, 'store']);
            Route::get('coordinations/{id}', [CoordinationApiController::class, 'show']);
            Route::post('coordinations/update/{id}', [CoordinationApiController::class, 'update']);
            Route::put('coordinations/{id}', [CoordinationApiController::class, 'update']);
            Route::post('coordinations/toggle-join/{id}', [CoordinationApiController::class, 'toggleJoinStatus']);
            Route::delete('coordinations/{id}', [CoordinationApiController::class, 'destroy']);
            Route::delete('coordinations/delete/{id}', [CoordinationApiController::class, 'destroy']);
        }
    });

    // Direct / Browser PDF download route with token parameter
    Route::get('call-report/download', [CallLogApiController::class, 'exportPdf']);
    if (!config('app.bank_loan_crm', true)) {
        Route::get('proposals/download-pdf/{id}', [ProposalApiController::class, 'exportPdf']);
    }
});

