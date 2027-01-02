<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\FinanceBankController;
use App\Http\Controllers\LeadSourceController;
use App\Http\Controllers\CoordinationController;
use App\Http\Controllers\LeadStageController;
use App\Http\Controllers\LeadRequirementController;
use App\Http\Controllers\LostReasonController;
use App\Http\Controllers\FollowupController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\GeneralSettingController;
use App\Http\Controllers\LeadSettingController;
use App\Http\Controllers\FollowupSettingController;
use App\Http\Controllers\CreditRequestSettingController;
use App\Http\Controllers\LeadDocumentController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\CallRecordingController;
use App\Http\Controllers\BankLoanReportController;
use App\Http\Controllers\CallLogController;
use App\Http\Controllers\DailyTargetController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\IncentiveController;
use App\Http\Controllers\DemoProcessController;
use App\Http\Controllers\DemoProcessSettingController;
use App\Http\Controllers\SaleClosedController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/server-commands/clear-cache', function () {

    // // Laravel caches
    Artisan::call('optimize:clear');

    // Spatie permission cache (IMPORTANT)
    Artisan::call('permission:cache-reset');

    return 'All caches cleared successfully!';
});
// Root admin route redirect
Route::get('/', function () {
    return Auth::check() ? redirect()->route('admin.dashboard') : redirect('/');
});

// login route
Route::match(['get', 'post'], 'login', [AuthController::class, 'login'])->name('login');
Route::match(['get', 'post'], 'logout', [AuthController::class, 'logout']);

Route::middleware(['auth', 'auth.session', \App\Http\Middleware\RequireTodayCheckIn::class])->group(function () {
    // dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::get('dashboard/calls-summary', [DashboardController::class, 'callsSummary'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.calls-summary');
    Route::get('dashboard/sale-closed-chart', [DashboardController::class, 'saleClosedChart'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.sale-closed-chart');

    // Notification routes
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/mark-as-read/{id}', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
    Route::post('notifications/mark-all-as-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');

    // profile
    Route::get('profile', [ProfileController::class, 'show'])
        ->middleware('permission:profile.view')
        ->name('profile.show');
    Route::post('profile/update', [ProfileController::class, 'updateProfile'])
        ->middleware('permission:profile.view')
        ->name('profile.update');
    Route::post('profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('permission:profile.password')
        ->name('profile.password');

    // Role routes
    Route::get('roles_with_filter', [RoleController::class, 'index'])
        ->middleware('permission:roles.view')
        ->name('roles.index');
    Route::match(['get', 'post'], 'add_role', [RoleController::class, 'add'])->middleware('permission:roles.create');
    Route::match(['get', 'post'], 'edit_role/{id}', [RoleController::class, 'update'])->middleware('permission:roles.edit');
    Route::post('delete_role/{id}', [RoleController::class, 'delete'])->middleware('permission:roles.delete');

    // Branch routes
    Route::get('branches', [BranchController::class, 'index'])
        ->middleware('permission:branches.view')
        ->name('branches.index');
    Route::get('branches/data', [BranchController::class, 'listData'])
        ->middleware('permission:branches.view')
        ->name('branches.data');
    Route::post('branches/store', [BranchController::class, 'store'])
        ->middleware('permission:branches.create')
        ->name('branches.store');
    Route::get('branches/edit/{id}', [BranchController::class, 'edit'])
        ->middleware('permission:branches.edit')
        ->name('branches.edit');
    Route::post('branches/update/{id}', [BranchController::class, 'update'])
        ->middleware('permission:branches.edit')
        ->name('branches.update');
    Route::delete('branches/delete/{id}', [BranchController::class, 'destroy'])
        ->middleware('permission:branches.delete')
        ->name('branches.delete');
    Route::post('branches/change-status/{id}', [BranchController::class, 'changeStatus'])
        ->middleware('permission:branches.edit')
        ->name('branches.change-status');

    // Team routes
    Route::get('teams', [TeamController::class, 'index'])
        ->middleware('permission:teams.view')
        ->name('teams.index');
    Route::get('teams/data', [TeamController::class, 'listData'])
        ->middleware('permission:teams.view')
        ->name('teams.data');
    Route::get('teams/by-branch/{branchId}', [TeamController::class, 'getByBranch'])
        ->name('teams.by-branch');
    Route::post('teams/store', [TeamController::class, 'store'])
        ->middleware('permission:teams.create')
        ->name('teams.store');
    Route::get('teams/edit/{id}', [TeamController::class, 'edit'])
        ->middleware('permission:teams.edit')
        ->name('teams.edit');
    Route::post('teams/update/{id}', [TeamController::class, 'update'])
        ->middleware('permission:teams.edit')
        ->name('teams.update');
    Route::delete('teams/delete/{id}', [TeamController::class, 'destroy'])
        ->middleware('permission:teams.delete')
        ->name('teams.delete');
    Route::post('teams/change-status/{id}', [TeamController::class, 'changeStatus'])
        ->middleware('permission:teams.edit')
        ->name('teams.change-status');

    // Staff routes
    Route::get('staff', [StaffController::class, 'index'])
        ->middleware('permission:staff.view')
        ->name('staff.index');
    Route::match(['get', 'post'], 'add_staff', [StaffController::class, 'add'])->middleware('permission:staff.create');
    Route::match(['get', 'post'], 'edit_staff/{id}', [StaffController::class, 'update'])->middleware('permission:staff.edit');
    Route::post('delete_staff/{id}', [StaffController::class, 'delete'])->middleware('permission:staff.delete');
    Route::post('staff/toggle-leave/{id}', [StaffController::class, 'toggleLeave'])->middleware('permission:staff.edit');

    // Customer routes
    Route::get('customers', [CustomerController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('customers.index');
    Route::get('customers/data', [CustomerController::class, 'listData'])
        ->middleware('permission:customers.view');
    Route::post('customers/store', [CustomerController::class, 'store'])
        ->middleware('permission:customers.create');
    Route::get('customers/edit/{id}', [CustomerController::class, 'edit'])
        ->middleware('permission:customers.edit');
    Route::get('customers/details/{id}', [CustomerController::class, 'getDetails'])
        ->name('customers.details');
    Route::post('customers/update/{id}', [CustomerController::class, 'update'])
        ->middleware('permission:customers.edit');
    Route::delete('customers/delete/{id}', [CustomerController::class, 'destroy'])
        ->middleware('permission:customers.delete');
    Route::post('customers/change-status/{id}', [CustomerController::class, 'changeStatus'])
        ->middleware('permission:customers.edit');
    Route::post('customers/transfer/{id}', [CustomerController::class, 'transfer'])
        ->middleware('permission:customers.edit')
        ->name('customers.transfer');

    // Dealer & Prime Dealer routes
    Route::get('dealers', [\App\Http\Controllers\DealerController::class, 'index'])
        ->middleware('permission:customers.view')
        ->name('dealers.index');
    Route::get('dealers/data', [\App\Http\Controllers\DealerController::class, 'listData'])
        ->middleware('permission:customers.view');
    Route::get('dealers/search', [\App\Http\Controllers\DealerController::class, 'search'])
        ->middleware('permission:leads.view')
        ->name('dealers.search');
    Route::post('dealers/store', [\App\Http\Controllers\DealerController::class, 'store'])
        ->middleware('permission:customers.create');
    Route::get('dealers/edit/{id}', [\App\Http\Controllers\DealerController::class, 'edit'])
        ->middleware('permission:customers.edit');
    Route::post('dealers/update/{id}', [\App\Http\Controllers\DealerController::class, 'update'])
        ->middleware('permission:customers.edit');
    Route::post('dealers/toggle-prime/{id}', [\App\Http\Controllers\DealerController::class, 'togglePrime'])
        ->middleware('permission:customers.edit');
    Route::post('dealers/toggle-quality/{id}', [\App\Http\Controllers\DealerController::class, 'toggleQuality'])
        ->middleware('permission:customers.view');
    Route::delete('dealers/delete/{id}', [\App\Http\Controllers\DealerController::class, 'destroy'])
        ->middleware('permission:customers.delete');
    Route::post('dealers/import', [\App\Http\Controllers\DealerController::class, 'import'])
        ->middleware('permission:customers.create')
        ->name('dealers.import');
    Route::get('dealers/sample-excel', [\App\Http\Controllers\DealerController::class, 'downloadSampleExcel'])
        ->middleware('permission:customers.view')
        ->name('dealers.sample-excel');

    // Lead Sources routes
    Route::get('lead-sources', [LeadSourceController::class, 'index'])
        ->middleware('permission:lead-sources.view')
        ->name('lead-sources.index');
    Route::get('lead-sources/data', [LeadSourceController::class, 'listData'])
        ->middleware('permission:lead-sources.view');
    Route::post('lead-sources/store', [LeadSourceController::class, 'store'])
        ->middleware('permission:lead-sources.create');
    Route::get('lead-sources/edit/{id}', [LeadSourceController::class, 'edit'])
        ->middleware('permission:lead-sources.edit');
    Route::post('lead-sources/update/{id}', [LeadSourceController::class, 'update'])
        ->middleware('permission:lead-sources.edit');
    Route::delete('lead-sources/delete/{id}', [LeadSourceController::class, 'destroy'])
        ->middleware('permission:lead-sources.delete');
    Route::post('lead-sources/change-status/{id}', [LeadSourceController::class, 'changeStatus'])
        ->middleware('permission:lead-sources.edit');

    // Finance Banks / Vendors routes
    Route::get('finance-banks', [FinanceBankController::class, 'index'])
        ->middleware('permission:lead-sources.view')
        ->name('finance-banks.index');
    Route::get('finance-banks/data', [FinanceBankController::class, 'listData'])
        ->middleware('permission:lead-sources.view');
    Route::post('finance-banks/store', [FinanceBankController::class, 'store'])
        ->middleware('permission:lead-sources.create');
    Route::get('finance-banks/edit/{id}', [FinanceBankController::class, 'edit'])
        ->middleware('permission:lead-sources.edit');
    Route::post('finance-banks/update/{id}', [FinanceBankController::class, 'update'])
        ->middleware('permission:lead-sources.edit');
    Route::delete('finance-banks/delete/{id}', [FinanceBankController::class, 'destroy'])
        ->middleware('permission:lead-sources.delete');
    Route::post('finance-banks/change-status/{id}', [FinanceBankController::class, 'changeStatus'])
        ->middleware('permission:lead-sources.edit');

    // Coordination routes
    Route::get('coordinations', [CoordinationController::class, 'index'])
        ->middleware('permission:coordinations.view')
        ->name('coordinations.index');
    Route::get('coordinations/data', [CoordinationController::class, 'listData'])
        ->middleware('permission:coordinations.view');
    Route::post('coordinations/store', [CoordinationController::class, 'store'])
        ->middleware('permission:coordinations.create');
    Route::get('coordinations/edit/{id}', [CoordinationController::class, 'edit'])
        ->middleware('permission:coordinations.edit');
    Route::post('coordinations/update/{id}', [CoordinationController::class, 'update'])
        ->middleware('permission:coordinations.edit');
    Route::delete('coordinations/delete/{id}', [CoordinationController::class, 'destroy'])
        ->middleware('permission:coordinations.delete');
    Route::post('coordinations/toggle-join/{id}', [CoordinationController::class, 'toggleJoinStatus'])
        ->middleware('permission:coordinations.view');

    // Demo Process routes
    Route::get('demo-processes', [DemoProcessController::class, 'index'])
        ->middleware('permission:demo-processes.view')
        ->name('demo-processes.index');
    Route::get('demo-processes/data', [DemoProcessController::class, 'listData'])
        ->middleware('permission:demo-processes.view');
    Route::post('demo-processes/store', [DemoProcessController::class, 'store'])
        ->middleware('permission:demo-processes.create');
    Route::get('demo-processes/edit/{id}', [DemoProcessController::class, 'edit'])
        ->middleware('permission:demo-processes.edit');
    Route::post('demo-processes/update/{id}', [DemoProcessController::class, 'update'])
        ->middleware('permission:demo-processes.edit');
    Route::post('demo-processes/update-status/{id}', [DemoProcessController::class, 'updateStatus'])
        ->middleware('permission:demo-processes.edit');
    Route::delete('demo-processes/delete/{id}', [DemoProcessController::class, 'destroy'])
        ->middleware('permission:demo-processes.delete');

    // Lead Stages routes
    Route::get('lead-stages', [LeadStageController::class, 'index'])
        ->middleware('permission:lead-stages.view')
        ->name('lead-stages.index');
    Route::get('lead-stages/data', [LeadStageController::class, 'listData'])
        ->middleware('permission:lead-stages.view');
    Route::post('lead-stages/store', [LeadStageController::class, 'store'])
        ->middleware('permission:lead-stages.create');
    Route::get('lead-stages/edit/{id}', [LeadStageController::class, 'edit'])
        ->middleware('permission:lead-stages.edit');
    Route::post('lead-stages/update/{id}', [LeadStageController::class, 'update'])
        ->middleware('permission:lead-stages.edit');
    Route::delete('lead-stages/delete/{id}', [LeadStageController::class, 'destroy'])
        ->middleware('permission:lead-stages.delete');
    Route::post('lead-stages/change-status/{id}', [LeadStageController::class, 'changeStatus'])
        ->middleware('permission:lead-stages.edit');

    // Lead Requirements routes
    Route::get('lead-requirements', [LeadRequirementController::class, 'index'])
        ->middleware('permission:lead-requirements.view')
        ->name('lead-requirements.index');
    Route::get('lead-requirements/data', [LeadRequirementController::class, 'listData'])
        ->middleware('permission:lead-requirements.view');
    Route::post('lead-requirements/store', [LeadRequirementController::class, 'store'])
        ->middleware('permission:lead-requirements.create');
    Route::get('lead-requirements/edit/{id}', [LeadRequirementController::class, 'edit'])
        ->middleware('permission:lead-requirements.edit');
    Route::post('lead-requirements/update/{id}', [LeadRequirementController::class, 'update'])
        ->middleware('permission:lead-requirements.edit');
    Route::get('lead-requirements/{id}/prices', [LeadRequirementController::class, 'getPrices'])
        ->name('lead-requirements.prices');
    Route::delete('lead-requirements/delete/{id}', [LeadRequirementController::class, 'destroy'])
        ->middleware('permission:lead-requirements.delete');
    Route::post('lead-requirements/change-status/{id}', [LeadRequirementController::class, 'changeStatus'])
        ->middleware('permission:lead-requirements.edit');

    // Lost Reasons routes
    Route::get('lost-reasons', [LostReasonController::class, 'index'])
        ->middleware('permission:lost-reasons.view')
        ->name('lost-reasons.index');
    Route::get('lost-reasons/data', [LostReasonController::class, 'listData'])
        ->middleware('permission:lost-reasons.view');
    Route::post('lost-reasons/store', [LostReasonController::class, 'store'])
        ->middleware('permission:lost-reasons.create');
    Route::get('lost-reasons/edit/{id}', [LostReasonController::class, 'edit'])
        ->middleware('permission:lost-reasons.edit');
    Route::post('lost-reasons/update/{id}', [LostReasonController::class, 'update'])
        ->middleware('permission:lost-reasons.edit');
    Route::delete('lost-reasons/delete/{id}', [LostReasonController::class, 'destroy'])
        ->middleware('permission:lost-reasons.delete');
    Route::post('lost-reasons/change-status/{id}', [LostReasonController::class, 'changeStatus'])
        ->middleware('permission:lost-reasons.edit');

    // Followups routes
    Route::get('followups', [FollowupController::class, 'index'])
        ->middleware('permission:followups.view')
        ->name('followups.index');
    Route::get('followups/data', [FollowupController::class, 'listData'])
        ->middleware('permission:followups.view');
    Route::get('followups/today-reminders', [FollowupController::class, 'getTodayReminders']);
    Route::get('followups/history', [FollowupController::class, 'history'])
        ->middleware('permission:followups.view')
        ->name('followups.history');
    Route::post('followups/store', [FollowupController::class, 'store'])
        ->middleware('permission:followups.create');
    Route::get('followups/edit/{id}', [FollowupController::class, 'edit'])
        ->middleware('permission:followups.edit');
    Route::post('followups/update/{id}', [FollowupController::class, 'update'])
        ->middleware('permission:followups.edit');
    Route::delete('followups/delete/{id}', [FollowupController::class, 'destroy'])
        ->middleware('permission:followups.delete');
    Route::post('followups/change-status/{id}', [FollowupController::class, 'changeStatus'])
        ->middleware('permission:followups.edit');
    Route::post('followups/reassign/{id}', [FollowupController::class, 'reassign']);
    Route::get('followups/reassignment-history', [FollowupController::class, 'reassignmentHistory']);
    Route::get('followups/leave-staff/{staffId}', [FollowupController::class, 'getLeaveStaffFollowups']);

    // Leads routes
    Route::get('leads', [LeadController::class, 'index'])
        ->middleware('permission:leads.view')
        ->name('leads.index');
    Route::get('leads/data', [LeadController::class, 'listData'])
        ->middleware('permission:leads.view');
    Route::post('leads/store', [LeadController::class, 'store'])
        ->middleware('permission:leads.create');
    Route::get('leads/edit/{id}', [LeadController::class, 'edit'])
        ->middleware('permission:leads.edit');
    Route::post('leads/update/{id}', [LeadController::class, 'update'])
        ->middleware('permission:leads.edit');
    Route::post('leads/update-stage/{id}', [LeadController::class, 'updateStage'])
        ->middleware('permission:leads.edit');
    Route::post('leads/toggle-quality/{id}', [LeadController::class, 'toggleQuality'])
        ->middleware('permission:leads.view');
    Route::delete('leads/delete/{id}', [LeadController::class, 'destroy'])
        ->middleware('permission:leads.delete');
    Route::post('leads/change-status/{id}', [LeadController::class, 'changeStatus'])
        ->middleware('permission:leads.edit');
    Route::post('leads/import', [LeadController::class, 'import'])
        ->middleware('permission:leads.create')
        ->name('leads.import');
    Route::get('leads/import-template', [LeadController::class, 'downloadImportTemplate'])
        ->middleware('permission:leads.view')
        ->name('leads.import-template');

    // Sale Closed routes
    Route::get('sale-closed', [SaleClosedController::class, 'index'])
        ->middleware('permission:sale-closed.view|leads.view')
        ->name('sale-closed.index');
    Route::get('sale-closed/data', [SaleClosedController::class, 'listData'])
        ->middleware('permission:sale-closed.view|leads.view')
        ->name('sale-closed.data');

    // Settings routes
    Route::get('settings/general', [GeneralSettingController::class, 'index'])
        ->middleware('permission:general-settings.view')
        ->name('settings.general');
    Route::post('settings/general', [GeneralSettingController::class, 'update'])
        ->middleware('permission:general-settings.edit')
        ->name('settings.general.update');

    Route::get('settings/lead', [LeadSettingController::class, 'index'])
        ->middleware('permission:lead-settings.view')
        ->name('settings.lead');
    Route::post('settings/lead', [LeadSettingController::class, 'update'])
        ->middleware('permission:lead-settings.edit')
        ->name('settings.lead.update');

    // Lead Additional Custom Fields routes
    Route::post('settings/lead/custom-fields/store', [LeadSettingController::class, 'storeCustomField'])
        ->middleware('permission:lead-settings.edit')
        ->name('settings.lead.custom-fields.store');
    Route::get('settings/lead/custom-fields/edit/{id}', [LeadSettingController::class, 'editCustomField'])
        ->middleware('permission:lead-settings.view')
        ->name('settings.lead.custom-fields.edit');
    Route::post('settings/lead/custom-fields/update/{id}', [LeadSettingController::class, 'updateCustomField'])
        ->middleware('permission:lead-settings.edit')
        ->name('settings.lead.custom-fields.update');
    Route::delete('settings/lead/custom-fields/delete/{id}', [LeadSettingController::class, 'destroyCustomField'])
        ->middleware('permission:lead-settings.edit')
        ->name('settings.lead.custom-fields.destroy');

    // Lead List Customization route
    Route::post('settings/lead/list-columns/save', [LeadSettingController::class, 'saveLeadListColumns'])
        ->middleware('permission:lead-settings.edit')
        ->name('settings.lead.list-columns.save');

    // Customer Settings routes
    Route::get('settings/customer', [\App\Http\Controllers\CustomerSettingController::class, 'index'])
        ->middleware('permission:customer-settings.view')
        ->name('settings.customer');

    Route::post('settings/customer/custom-fields/store', [\App\Http\Controllers\CustomerSettingController::class, 'storeCustomField'])
        ->middleware('permission:customer-settings.edit')
        ->name('settings.customer.custom-fields.store');
    Route::get('settings/customer/custom-fields/edit/{id}', [\App\Http\Controllers\CustomerSettingController::class, 'editCustomField'])
        ->middleware('permission:customer-settings.view')
        ->name('settings.customer.custom-fields.edit');
    Route::post('settings/customer/custom-fields/update/{id}', [\App\Http\Controllers\CustomerSettingController::class, 'updateCustomField'])
        ->middleware('permission:customer-settings.edit')
        ->name('settings.customer.custom-fields.update');
    Route::delete('settings/customer/custom-fields/delete/{id}', [\App\Http\Controllers\CustomerSettingController::class, 'destroyCustomField'])
        ->middleware('permission:customer-settings.edit')
        ->name('settings.customer.custom-fields.destroy');

    Route::post('settings/customer/list-columns/save', [\App\Http\Controllers\CustomerSettingController::class, 'saveCustomerListColumns'])
        ->middleware('permission:customer-settings.edit')
        ->name('settings.customer.list-columns.save');

    // Followup Settings routes
    Route::get('settings/followup', [FollowupSettingController::class, 'index'])
        ->middleware('permission:followup-settings.view')
        ->name('settings.followup');

    Route::post('settings/followup/custom-fields/store', [FollowupSettingController::class, 'storeCustomField'])
        ->middleware('permission:followup-settings.edit')
        ->name('settings.followup.custom-fields.store');
    Route::get('settings/followup/custom-fields/edit/{id}', [FollowupSettingController::class, 'editCustomField'])
        ->middleware('permission:followup-settings.view')
        ->name('settings.followup.custom-fields.edit');
    Route::post('settings/followup/custom-fields/update/{id}', [FollowupSettingController::class, 'updateCustomField'])
        ->middleware('permission:followup-settings.edit')
        ->name('settings.followup.custom-fields.update');
    Route::delete('settings/followup/custom-fields/delete/{id}', [FollowupSettingController::class, 'destroyCustomField'])
        ->middleware('permission:followup-settings.edit')
        ->name('settings.followup.custom-fields.destroy');

    Route::post('settings/followup/list-columns/save', [FollowupSettingController::class, 'saveFollowupListColumns'])
        ->middleware('permission:followup-settings.edit')
        ->name('settings.followup.list-columns.save');

    // Credit Request Settings routes
    Route::get('settings/credit-request', [CreditRequestSettingController::class, 'index'])
        ->middleware('permission:credit-request-settings.view')
        ->name('settings.credit_request');

    Route::post('settings/credit-request/custom-fields/store', [CreditRequestSettingController::class, 'storeCustomField'])
        ->middleware('permission:credit-request-settings.edit')
        ->name('settings.credit_request.custom_fields.store');
    Route::get('settings/credit-request/custom-fields/edit/{id}', [CreditRequestSettingController::class, 'editCustomField'])
        ->middleware('permission:credit-request-settings.view')
        ->name('settings.credit_request.custom_fields.edit');
    Route::post('settings/credit-request/custom-fields/update/{id}', [CreditRequestSettingController::class, 'updateCustomField'])
        ->middleware('permission:credit-request-settings.edit')
        ->name('settings.credit_request.custom_fields.update');
    Route::delete('settings/credit-request/custom-fields/destroy/{id}', [CreditRequestSettingController::class, 'destroyCustomField'])
        ->middleware('permission:credit-request-settings.edit')
        ->name('settings.credit_request.custom_fields.destroy');

    Route::post('settings/credit-request/save-columns', [CreditRequestSettingController::class, 'saveCreditRequestListColumns'])
        ->middleware('permission:credit-request-settings.edit')
        ->name('settings.credit_request.save_columns');

    // Proposal & Payment Settings + Shared Static Fields Config
    Route::get('settings/proposal', [\App\Http\Controllers\ProposalSettingController::class, 'index'])
        ->middleware('permission:proposal-settings.view')
        ->name('settings.proposal');
    Route::post('settings/proposal/save-columns', [\App\Http\Controllers\ProposalSettingController::class, 'saveColumns'])
        ->middleware('permission:proposal-settings.edit')
        ->name('settings.proposal.save_columns');
    Route::post('settings/proposal/custom-fields/store', [\App\Http\Controllers\ProposalSettingController::class, 'storeCustomField'])
        ->middleware('permission:proposal-settings.edit')
        ->name('settings.proposal.custom_fields.store');
    Route::get('settings/proposal/custom-fields/edit/{id}', [\App\Http\Controllers\ProposalSettingController::class, 'editCustomField'])
        ->middleware('permission:proposal-settings.view')
        ->name('settings.proposal.custom_fields.edit');
    Route::post('settings/proposal/custom-fields/update/{id}', [\App\Http\Controllers\ProposalSettingController::class, 'updateCustomField'])
        ->middleware('permission:proposal-settings.edit')
        ->name('settings.proposal.custom_fields.update');
    Route::delete('settings/proposal/custom-fields/destroy/{id}', [\App\Http\Controllers\ProposalSettingController::class, 'destroyCustomField'])
        ->middleware('permission:proposal-settings.edit')
        ->name('settings.proposal.custom_fields.destroy');

    Route::get('settings/payment', [\App\Http\Controllers\PaymentSettingController::class, 'index'])
        ->middleware('permission:payment-settings.view')
        ->name('settings.payment');
    Route::post('settings/payment/save-columns', [\App\Http\Controllers\PaymentSettingController::class, 'saveColumns'])
        ->middleware('permission:payment-settings.edit')
        ->name('settings.payment.save_columns');
    Route::post('settings/payment/custom-fields/store', [\App\Http\Controllers\PaymentSettingController::class, 'storeCustomField'])
        ->middleware('permission:payment-settings.edit')
        ->name('settings.payment.custom_fields.store');
    Route::get('settings/payment/custom-fields/edit/{id}', [\App\Http\Controllers\PaymentSettingController::class, 'editCustomField'])
        ->middleware('permission:payment-settings.view')
        ->name('settings.payment.custom_fields.edit');
    Route::post('settings/payment/custom-fields/update/{id}', [\App\Http\Controllers\PaymentSettingController::class, 'updateCustomField'])
        ->middleware('permission:payment-settings.edit')
        ->name('settings.payment.custom_fields.update');
    Route::delete('settings/payment/custom-fields/destroy/{id}', [\App\Http\Controllers\PaymentSettingController::class, 'destroyCustomField'])
        ->middleware('permission:payment-settings.edit')
        ->name('settings.payment.custom_fields.destroy');

    Route::post('settings/static-fields/save', [\App\Http\Controllers\ProposalSettingController::class, 'saveStaticFields'])
        ->middleware('permission:general-settings.edit|lead-settings.edit|customer-settings.edit|followup-settings.edit|credit-request-settings.edit|demo-process-settings.edit|proposal-settings.edit|payment-settings.edit')
        ->name('settings.static_fields.save');

    // Demo Process Settings routes
    Route::get('settings/demo-process', [DemoProcessSettingController::class, 'index'])
        ->middleware('permission:demo-process-settings.view')
        ->name('settings.demo_process');

    Route::post('settings/demo-process/custom-fields/store', [DemoProcessSettingController::class, 'storeCustomField'])
        ->middleware('permission:demo-process-settings.edit')
        ->name('settings.demo_process.custom-fields.store');
    Route::get('settings/demo-process/custom-fields/edit/{id}', [DemoProcessSettingController::class, 'editCustomField'])
        ->middleware('permission:demo-process-settings.view')
        ->name('settings.demo_process.custom-fields.edit');
    Route::post('settings/demo-process/custom-fields/update/{id}', [DemoProcessSettingController::class, 'updateCustomField'])
        ->middleware('permission:demo-process-settings.edit')
        ->name('settings.demo_process.custom-fields.update');
    Route::delete('settings/demo-process/custom-fields/delete/{id}', [DemoProcessSettingController::class, 'destroyCustomField'])
        ->middleware('permission:demo-process-settings.edit')
        ->name('settings.demo_process.custom-fields.destroy');

    Route::post('settings/demo-process/list-columns/save', [DemoProcessSettingController::class, 'saveDemoProcessListColumns'])
        ->middleware('permission:demo-process-settings.edit')
        ->name('settings.demo_process.list-columns.save');
    Route::post('settings/demo-process/save-columns', [DemoProcessSettingController::class, 'saveDemoProcessListColumns'])
        ->middleware('permission:demo-process-settings.edit')
        ->name('settings.demo_process.save_columns');

    // Lead Documents routes
    Route::get('lead-documents', [LeadDocumentController::class, 'index'])
        ->middleware('permission:lead-documents.view')
        ->name('lead-documents.index');
    Route::get('lead-documents/data', [LeadDocumentController::class, 'listData'])
        ->middleware('permission:lead-documents.view');
    Route::post('lead-documents/store', [LeadDocumentController::class, 'store'])
        ->middleware('permission:lead-documents.create');
    Route::get('lead-documents/edit/{id}', [LeadDocumentController::class, 'edit'])
        ->middleware('permission:lead-documents.edit');
    Route::post('lead-documents/update/{id}', [LeadDocumentController::class, 'update'])
        ->middleware('permission:lead-documents.edit');
    Route::delete('lead-documents/delete/{id}', [LeadDocumentController::class, 'destroy'])
        ->middleware('permission:lead-documents.delete');
    Route::get('lead-documents/download/{id}', [LeadDocumentController::class, 'download'])
        ->middleware('permission:lead-documents.view');

    // Templates routes
    Route::get('templates', [TemplateController::class, 'index'])
        ->middleware('permission:templates.view')
        ->name('templates.index');
    Route::get('templates/data', [TemplateController::class, 'listData'])
        ->middleware('permission:templates.view');
    Route::post('templates/store', [TemplateController::class, 'store'])
        ->middleware('permission:templates.create');
    Route::get('templates/edit/{id}', [TemplateController::class, 'edit'])
        ->middleware('permission:templates.edit');
    Route::post('templates/update/{id}', [TemplateController::class, 'update'])
        ->middleware('permission:templates.edit');
    Route::delete('templates/delete/{id}', [TemplateController::class, 'destroy'])
        ->middleware('permission:templates.delete');
    Route::post('templates/change-status/{id}', [TemplateController::class, 'changeStatus'])
        ->middleware('permission:templates.edit');

    // Call Recordings routes
    Route::get('call-recordings', [CallRecordingController::class, 'index'])
        ->middleware('permission:call-recordings.view')
        ->name('call-recordings.index');
    Route::get('call-recordings/data', [CallRecordingController::class, 'listData'])
        ->middleware('permission:call-recordings.view');
    Route::post('call-recordings/store', [CallRecordingController::class, 'store'])
        ->middleware('permission:call-recordings.create');
    Route::get('call-recordings/edit/{id}', [CallRecordingController::class, 'edit'])
        ->middleware('permission:call-recordings.edit');
    Route::post('call-recordings/update/{id}', [CallRecordingController::class, 'update'])
        ->middleware('permission:call-recordings.edit');
    Route::delete('call-recordings/delete/{id}', [CallRecordingController::class, 'destroy'])
        ->middleware('permission:call-recordings.delete');
    Route::get('call-recordings/{id}/play', [CallRecordingController::class, 'play'])
        ->middleware('permission:call-recordings.view')
        ->name('call-recordings.play');

    // Call Logs routes
    Route::get('call-logs', [CallLogController::class, 'index'])
        ->middleware('permission:call-logs.view')
        ->name('call-logs.index');
    Route::get('call-logs/data', [CallLogController::class, 'listData'])
        ->middleware('permission:call-logs.view');
    Route::post('call-logs/store', [CallLogController::class, 'store'])
        ->middleware('permission:call-logs.create');
    Route::get('call-logs/edit/{id}', [CallLogController::class, 'edit'])
        ->middleware('permission:call-logs.edit');
    Route::post('call-logs/update/{id}', [CallLogController::class, 'update'])
        ->middleware('permission:call-logs.edit');
    Route::delete('call-logs/delete/{id}', [CallLogController::class, 'destroy'])
        ->middleware('permission:call-logs.delete');

    // Call Log Report routes
    Route::get('call-logs/report', [CallLogController::class, 'report'])
        ->middleware('permission:call-log-reports.view')
        ->name('call-logs.report');
    Route::get('call-logs/report/data', [CallLogController::class, 'reportData'])
        ->middleware('permission:call-log-reports.view');

    // Daily Target Management routes
    Route::get('daily-targets', [DailyTargetController::class, 'index'])
        ->middleware('permission:daily-targets.view')
        ->name('daily-targets.index');
    Route::get('daily-targets/data', [DailyTargetController::class, 'listData'])
        ->middleware('permission:daily-targets.view')
        ->name('daily-targets.data');
    Route::post('daily-targets/{id}', [DailyTargetController::class, 'update'])
        ->middleware('permission:daily-targets.edit')
        ->name('daily-targets.update');

    // Bank Loan Reports routes
    Route::get('loan-reports', [BankLoanReportController::class, 'index'])
        ->middleware('permission:loan-reports.view')
        ->name('loan-reports.index');
    Route::get('loan-reports/data', [BankLoanReportController::class, 'listData'])
        ->middleware('permission:loan-reports.view')
        ->name('loan-reports.data');
    Route::get('loan-reports/export-csv', [BankLoanReportController::class, 'exportCsv'])
        ->middleware('permission:loan-reports.view')
        ->name('loan-reports.export-csv');
    Route::get('loan-reports/export-pdf', [BankLoanReportController::class, 'exportPdf'])
        ->middleware('permission:loan-reports.view')
        ->name('loan-reports.export-pdf');

    // AI Call Quality Reports & Daily Follow-up PDF
    Route::get('ai-quality-reports', [\App\Http\Controllers\AiQualityReportController::class, 'index'])
        ->middleware('permission:call-recordings.view')
        ->name('ai-quality-reports.index');
    Route::post('ai-quality-reports/analyze', [\App\Http\Controllers\AiQualityReportController::class, 'analyzeNow'])
        ->middleware('permission:call-recordings.view')
        ->name('ai-quality-reports.analyze');
    Route::post('ai-quality-reports/reanalyze/{id}', [\App\Http\Controllers\AiQualityReportController::class, 'reanalyzeRecording'])
        ->middleware('permission:call-recordings.view')
        ->name('ai-quality-reports.reanalyze');
    Route::get('ai-quality-reports/pdf', [\App\Http\Controllers\AiQualityReportController::class, 'exportPdf'])
        ->middleware('permission:call-recordings.view')
        ->name('ai-quality-reports.pdf');

    // Attendance routes
    Route::get('attendance', [AttendanceController::class, 'index'])
        ->middleware('permission:attendance.view')
        ->name('attendance.index');
    Route::get('attendance/data', [AttendanceController::class, 'listData'])
        ->middleware('permission:attendance.view');
    Route::post('attendance/store', [AttendanceController::class, 'store'])
        ->middleware('permission:attendance.create');
    Route::get('attendance/edit/{id}', [AttendanceController::class, 'edit'])
        ->middleware('permission:attendance.edit');
    Route::post('attendance/update/{id}', [AttendanceController::class, 'update'])
        ->middleware('permission:attendance.edit');
    Route::delete('attendance/delete/{id}', [AttendanceController::class, 'destroy'])
        ->middleware('permission:attendance.delete');
    Route::post('attendance/mark-self', [AttendanceController::class, 'markSelfAttendance'])
        ->name('attendance.mark-self');

    // Attendance Report routes
    Route::get('attendance/report', [AttendanceController::class, 'report'])
        ->middleware('permission:attendance-reports.view')
        ->name('attendance.report');
    Route::get('attendance/report/data', [AttendanceController::class, 'reportData'])
        ->middleware('permission:attendance-reports.view');
    // Leave Management routes
    Route::get('leaves', [LeaveController::class, 'index'])
        ->middleware('permission:leaves.view')
        ->name('leaves.index');
    Route::get('leaves/data', [LeaveController::class, 'listData'])
        ->middleware('permission:leaves.view');
    Route::post('leaves/store', [LeaveController::class, 'store'])
        ->middleware('permission:leaves.create');
    Route::post('leaves/approve/{id}', [LeaveController::class, 'approve'])
        ->middleware('permission:leaves.approve');
    Route::post('leaves/reject/{id}', [LeaveController::class, 'reject'])
        ->middleware('permission:leaves.approve');
    Route::delete('leaves/delete/{id}', [LeaveController::class, 'destroy'])
        ->middleware('permission:leaves.delete');
    Route::get('leaves/salary-report', [LeaveController::class, 'salaryReportData'])
        ->middleware('permission:salary.view');
    Route::post('leaves/salary-report/update-adjustment', [LeaveController::class, 'updateSalaryAdjustment'])
        ->middleware('permission:salary.edit');
    Route::post('leaves/salary-report/reset-adjustment', [LeaveController::class, 'resetSalaryAdjustment'])
        ->middleware('permission:salary.edit');

    // Customer additional routes (Search & Import)
    Route::get('customers/search', [CustomerController::class, 'search'])
        ->middleware('permission:customers.view')
        ->name('customers.search');
    Route::post('customers/import', [CustomerController::class, 'import'])
        ->middleware('permission:customers.create')
        ->name('customers.import');
    Route::get('customers/download-sample-excel', [CustomerController::class, 'downloadSampleExcel'])
        ->middleware('permission:customers.view')
        ->name('customers.sample-excel');

    // Credit Requests routes
    Route::get('credit-requests', [\App\Http\Controllers\CreditRequestController::class, 'index'])
        ->middleware('permission:credit-requests.view')
        ->name('credit-requests.index');
    Route::post('credit-requests', [\App\Http\Controllers\CreditRequestController::class, 'store'])
        ->middleware('permission:credit-requests.create');
    Route::get('credit-requests/data', [\App\Http\Controllers\CreditRequestController::class, 'listData'])
        ->middleware('permission:credit-requests.view');
    Route::post('credit-requests/store', [\App\Http\Controllers\CreditRequestController::class, 'store'])
        ->middleware('permission:credit-requests.create');
    Route::get('credit-requests/edit/{id}', [\App\Http\Controllers\CreditRequestController::class, 'edit'])
        ->middleware('permission:credit-requests.view');
    Route::post('credit-requests/update/{id}', [\App\Http\Controllers\CreditRequestController::class, 'update'])
        ->middleware('permission:credit-requests.create');
    Route::post('credit-requests/approve-admin/{id}', [\App\Http\Controllers\CreditRequestController::class, 'approveAdmin'])
        ->middleware('permission:credit-requests.approve_admin');
    Route::post('credit-requests/approve-support/{id}', [\App\Http\Controllers\CreditRequestController::class, 'approveSupport'])
        ->middleware('role_or_permission:Super Admin|Admin|support1|Support1|credit-requests.approve_support');
    Route::post('credit-requests/reject/{id}', [\App\Http\Controllers\CreditRequestController::class, 'reject'])
        ->middleware('permission:credit-requests.approve_admin');
    Route::delete('credit-requests/delete/{id}', [\App\Http\Controllers\CreditRequestController::class, 'destroy'])
        ->middleware('permission:credit-requests.delete');

    // Payments routes
    Route::get('payments', [\App\Http\Controllers\PaymentController::class, 'index'])
        ->middleware('permission:payments.view')
        ->name('payments.index');
    Route::get('payments/data', [\App\Http\Controllers\PaymentController::class, 'listData'])
        ->middleware('permission:payments.view');
    Route::post('payments/store', [\App\Http\Controllers\PaymentController::class, 'store'])
        ->middleware('permission:payments.create');
    Route::get('payments/edit/{id}', [\App\Http\Controllers\PaymentController::class, 'edit'])
        ->middleware('permission:payments.edit');
    Route::post('payments/update/{id}', [\App\Http\Controllers\PaymentController::class, 'update'])
        ->middleware('permission:payments.edit');
    Route::delete('payments/delete/{id}', [\App\Http\Controllers\PaymentController::class, 'destroy'])
        ->middleware('permission:payments.delete');

    // Proposals routes
    Route::get('proposals', [\App\Http\Controllers\ProposalController::class, 'index'])
        ->middleware('permission:proposals.view')
        ->name('proposals.index');
    Route::get('proposals/data', [\App\Http\Controllers\ProposalController::class, 'listData'])
        ->middleware('permission:proposals.view');
    Route::post('proposals/store', [\App\Http\Controllers\ProposalController::class, 'store'])
        ->middleware('permission:proposals.create');
    Route::get('proposals/show/{id}', [\App\Http\Controllers\ProposalController::class, 'show'])
        ->middleware('permission:proposals.view');
    Route::get('proposals/edit/{id}', [\App\Http\Controllers\ProposalController::class, 'edit'])
        ->middleware('permission:proposals.edit');
    Route::post('proposals/update/{id}', [\App\Http\Controllers\ProposalController::class, 'update'])
        ->middleware('permission:proposals.edit');
    Route::delete('proposals/delete/{id}', [\App\Http\Controllers\ProposalController::class, 'destroy'])
        ->middleware('permission:proposals.delete');
    Route::get('proposals/print/{id}', [\App\Http\Controllers\ProposalController::class, 'print'])
        ->middleware('permission:proposals.view')
        ->name('proposals.print');

    // 1. Pending Works routes
    Route::get('pending-works', [\App\Http\Controllers\PendingWorkController::class, 'index'])
        ->middleware('permission:pending-works.view')
        ->name('pending-works.index');
    Route::get('pending-works/data', [\App\Http\Controllers\PendingWorkController::class, 'listData'])
        ->middleware('permission:pending-works.view');
    Route::post('pending-works/store', [\App\Http\Controllers\PendingWorkController::class, 'store'])
        ->middleware('permission:pending-works.create');
    Route::get('pending-works/edit/{id}', [\App\Http\Controllers\PendingWorkController::class, 'edit'])
        ->middleware('permission:pending-works.edit');
    Route::post('pending-works/update/{id}', [\App\Http\Controllers\PendingWorkController::class, 'update'])
        ->middleware('permission:pending-works.edit');
    Route::post('pending-works/change-status/{id}', [\App\Http\Controllers\PendingWorkController::class, 'changeStatus'])
        ->middleware('permission:pending-works.edit');
    Route::delete('pending-works/delete/{id}', [\App\Http\Controllers\PendingWorkController::class, 'destroy'])
        ->middleware('permission:pending-works.delete');

    // 2. Daily Learnings routes
    Route::get('daily-learnings', [\App\Http\Controllers\DailyLearningController::class, 'index'])
        ->middleware('permission:daily-learnings.view')
        ->name('daily-learnings.index');
    Route::get('daily-learnings/data', [\App\Http\Controllers\DailyLearningController::class, 'listData'])
        ->middleware('permission:daily-learnings.view');
    Route::post('daily-learnings/store', [\App\Http\Controllers\DailyLearningController::class, 'store'])
        ->middleware('permission:daily-learnings.create');
    Route::get('daily-learnings/edit/{id}', [\App\Http\Controllers\DailyLearningController::class, 'edit'])
        ->middleware('permission:daily-learnings.edit');
    Route::post('daily-learnings/update/{id}', [\App\Http\Controllers\DailyLearningController::class, 'update'])
        ->middleware('permission:daily-learnings.edit');
    Route::delete('daily-learnings/delete/{id}', [\App\Http\Controllers\DailyLearningController::class, 'destroy'])
        ->middleware('permission:daily-learnings.delete');

    // Extra Work routes
    Route::get('extra-works', [\App\Http\Controllers\ExtraWorkController::class, 'index'])
        ->middleware('permission:extra-works.view')
        ->name('extra-works.index');
    Route::get('extra-works/data', [\App\Http\Controllers\ExtraWorkController::class, 'listData'])
        ->middleware('permission:extra-works.view');
    Route::post('extra-works/store', [\App\Http\Controllers\ExtraWorkController::class, 'store'])
        ->middleware('permission:extra-works.create');
    Route::get('extra-works/edit/{id}', [\App\Http\Controllers\ExtraWorkController::class, 'edit'])
        ->middleware('permission:extra-works.edit');
    Route::post('extra-works/update/{id}', [\App\Http\Controllers\ExtraWorkController::class, 'update'])
        ->middleware('permission:extra-works.edit');
    Route::delete('extra-works/delete/{id}', [\App\Http\Controllers\ExtraWorkController::class, 'destroy'])
        ->middleware('permission:extra-works.delete');

    // 3. Commitments routes
    Route::get('commitments', [\App\Http\Controllers\CommitmentController::class, 'index'])
        ->middleware('permission:commitments.view')
        ->name('commitments.index');
    Route::get('commitments/data', [\App\Http\Controllers\CommitmentController::class, 'listData'])
        ->middleware('permission:commitments.view');
    Route::post('commitments/store', [\App\Http\Controllers\CommitmentController::class, 'store'])
        ->middleware('permission:commitments.create');
    Route::get('commitments/edit/{id}', [\App\Http\Controllers\CommitmentController::class, 'edit'])
        ->middleware('permission:commitments.edit');
    Route::post('commitments/update/{id}', [\App\Http\Controllers\CommitmentController::class, 'update'])
        ->middleware('permission:commitments.edit');
    Route::delete('commitments/delete/{id}', [\App\Http\Controllers\CommitmentController::class, 'destroy'])
        ->middleware('permission:commitments.delete');

    // Staff Permission Request routes
    Route::get('permissions/data', [LeaveController::class, 'listPermissions'])
        ->middleware('permission:permissions.view');
    Route::post('permissions/store', [LeaveController::class, 'storePermission'])
        ->middleware('permission:permissions.create');
    Route::post('permissions/approve/{id}', [LeaveController::class, 'approvePermission'])
        ->middleware('permission:permissions.approve');
    Route::post('permissions/reject/{id}', [LeaveController::class, 'rejectPermission'])
        ->middleware('permission:permissions.approve');

    // Incentive routes
    Route::get('incentives', [IncentiveController::class, 'index'])
        ->middleware('permission:incentives.view')
        ->name('incentives.index');
    Route::get('incentives/data', [IncentiveController::class, 'listData'])
        ->middleware('permission:incentives.view');
    Route::post('incentives/store', [IncentiveController::class, 'store'])
        ->middleware('permission:incentives.create');
    Route::get('incentives/edit/{id}', [IncentiveController::class, 'edit'])
        ->middleware('permission:incentives.edit');
    Route::post('incentives/update/{id}', [IncentiveController::class, 'update'])
        ->middleware('permission:incentives.edit');
    Route::delete('incentives/delete/{id}', [IncentiveController::class, 'destroy'])
        ->middleware('permission:incentives.delete');

    // Audit Log routes
    Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])
        ->middleware('permission:audit-logs.view')
        ->name('audit_logs.index');
    Route::get('audit-logs/data', [\App\Http\Controllers\AuditLogController::class, 'listData'])
        ->middleware('permission:audit-logs.view')
        ->name('audit_logs.data');
    Route::get('audit-logs/show/{id}', [\App\Http\Controllers\AuditLogController::class, 'show'])
        ->middleware('permission:audit-logs.view')
        ->name('audit_logs.show');
    Route::get('audit-logs/export', [\App\Http\Controllers\AuditLogController::class, 'export'])
        ->middleware('permission:audit-logs.view')
        ->name('audit_logs.export');
});
