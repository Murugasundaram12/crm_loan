<?php

namespace Tests\Feature;

use App\Http\Controllers\BankLoanReportController;
use App\Http\Controllers\DashboardController;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\LeaveRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\SmsService;
use Database\Seeders\BankDemoDataSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankDemoDataSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Ensure existing Super Admin (ID 1) is preserved and untouched
        User::create([
            'name' => 'Existing Super Admin',
            'email' => 'admin@gmail.com',
            'password' => bcrypt('existing-secret'),
            'status' => 1,
        ]);
    }

    private function createMinimalSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('designation')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->integer('daily_call_target')->nullable();
            $table->decimal('base_salary', 10, 2)->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('roles', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('permissions', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('model_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('branches', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_user', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('teams', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('team_user', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('team_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('customers', function ($table) {
            $table->id('customer_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('name');
            $table->string('mobile')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('owner_by')->nullable();
            $table->unsignedBigInteger('assign_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_customer', function ($table) {
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('customer_id');
        });

        Schema::create('customer_team', function ($table) {
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('team_id');
        });

        Schema::create('lead_stages', function ($table) {
            $table->id('lead_stage_id');
            $table->string('name');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lead_requirements', function ($table) {
            $table->id('lead_requirements_id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_type')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('lead_title')->nullable();
            $table->unsignedBigInteger('lead_source_id')->nullable();
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('lead_requirement_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('priority')->nullable();
            $table->decimal('expected_amount', 12, 2)->nullable();
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->decimal('debited_amount', 12, 2)->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->integer('vehicle_year')->nullable();
            $table->text('description')->nullable();
            $table->text('custom_fields')->nullable();
            $table->dateTime('next_followup_date')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('lost_reason_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_lead', function ($table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('lead_team', function ($table) {
            $table->id();
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('team_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('lead_documents', function ($table) {
            $table->id('lead_documents_id');
            $table->unsignedBigInteger('lead_id');
            $table->string('document_type');
            $table->string('file_name')->nullable();
            $table->string('file_path');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('followup_type')->nullable();
            $table->string('duration')->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('next_followup_date')->nullable();
            $table->string('followup_status')->nullable();
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_log_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('call_status')->nullable();
            $table->dateTime('call_start_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_recordings', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('recording_file')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attendance', function ($table) {
            $table->id('attendance_id');
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->string('check_in')->nullable();
            $table->string('check_out')->nullable();
            $table->string('status')->default('Present');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_requests', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->decimal('number_of_days', 5, 2)->default(1);
            $table->string('leave_type')->nullable();
            $table->text('reason')->nullable();
            $table->string('status')->default('Pending');
            $table->string('approval_stage')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('action')->nullable();
            $table->string('module')->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->text('description')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function test_bank_demo_data_seeder_is_idempotent_and_triggers_no_external_side_effects(): void
    {
        Notification::fake();
        Http::fake();

        $this->seed(BankDemoDataSeeder::class);

        $firstCounts = [
            'branches'       => Branch::count(),
            'teams'          => Team::count(),
            'users'          => User::count(),
            'customers'      => Customer::count(),
            'leads'          => Lead::count(),
            'lead_stages'    => LeadStage::count(),
            'categories'     => LeadRequirement::count(),
            'documents'      => LeadDocument::count(),
            'followups'      => Followup::count(),
            'call_logs'      => CallLog::count(),
            'attendance'     => Attendance::count(),
            'leave_requests' => LeaveRequest::count(),
        ];

        $this->assertEquals(2, $firstCounts['branches']);
        $this->assertEquals(3, $firstCounts['teams']);
        $this->assertEquals(8, $firstCounts['users']); // 1 existing Super Admin + 7 demo users
        $this->assertEquals(6, $firstCounts['customers']);
        $this->assertEquals(6, $firstCounts['leads']);
        $this->assertEquals(6, $firstCounts['lead_stages']);
        $this->assertEquals(4, $firstCounts['categories']);
        $this->assertEquals(4, $firstCounts['followups']);
        $this->assertEquals(8, $firstCounts['call_logs']);
        $this->assertEquals(3, $firstCounts['attendance']);
        $this->assertEquals(2, $firstCounts['leave_requests']);

        // Run seeder a second time: counts must remain identical
        $this->seed(BankDemoDataSeeder::class);

        $this->assertEquals($firstCounts['branches'], Branch::count());
        $this->assertEquals($firstCounts['teams'], Team::count());
        $this->assertEquals($firstCounts['users'], User::count());
        $this->assertEquals($firstCounts['customers'], Customer::count());
        $this->assertEquals($firstCounts['leads'], Lead::count());
        $this->assertEquals($firstCounts['documents'], LeadDocument::count());
        $this->assertEquals($firstCounts['followups'], Followup::count());
        $this->assertEquals($firstCounts['call_logs'], CallLog::count());
        $this->assertEquals($firstCounts['attendance'], Attendance::count());
        $this->assertEquals($firstCounts['leave_requests'], LeaveRequest::count());

        // Existing Super Admin remains untouched
        $superAdmin = User::find(1);
        $this->assertEquals('Existing Super Admin', $superAdmin->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('existing-secret', $superAdmin->password));

        // Zero external notifications or HTTP calls triggered
        Notification::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_dashboard_and_all_five_phase_10_reports_work_with_seeded_demo_data(): void
    {
        $this->seed(BankDemoDataSeeder::class);

        $bankManager = User::where('email', 'manager@bankdemo.local')->firstOrFail();
        $reportController = app(BankLoanReportController::class);
        $dashboardController = app(DashboardController::class);

        $req = new Request();

        $dashboard = $dashboardController->buildBankDashboardData($bankManager, $req);
        $this->assertEquals(6, $dashboard['summary_cards']['total_loan_leads']);
        $this->assertGreaterThan(0, $dashboard['summary_cards']['today_total_calls']);

        $catReport = $reportController->loanCategoryReport($bankManager, $req);
        $this->assertEquals(6, $catReport['summary']['total_leads']);
        $this->assertEquals(4, $catReport['summary']['total_categories']);

        $statusReport = $reportController->loanStatusReport($bankManager, $req);
        $this->assertEquals(6, $statusReport['summary']['total_leads']);
        $this->assertEquals(6, $statusReport['summary']['total_statuses']);

        $docReport = $reportController->documentPendingReport($bankManager, $req);
        $this->assertEquals(6, $docReport['summary']['total_checked_leads']);
        $this->assertEquals(2, $docReport['summary']['pending_leads_count']);
        $this->assertEquals(4, $docReport['summary']['complete_leads_count']);

        $approvedReport = $reportController->approvedDebitedReport($bankManager, $req);
        $this->assertEquals(3, $approvedReport['summary']['total_leads']);
        $this->assertEquals(3230000.0, $approvedReport['summary']['total_approved']);
        $this->assertEquals(780000.0, $approvedReport['summary']['total_debited']);
        $this->assertEquals(2450000.0, $approvedReport['summary']['total_pending']);

        $targetReport = $reportController->targetAchievementReport($bankManager, $req);
        $this->assertGreaterThan(0, $targetReport['summary']['total_completed']);
    }
}
