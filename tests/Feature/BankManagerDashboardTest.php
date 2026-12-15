<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankManagerDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);
    }

    private function createSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('designation')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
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
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('teams', function ($table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('team_user', function ($table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role_in_team')->nullable();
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
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('lead_title');
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('lead_requirement_id')->nullable();
            $table->decimal('expected_amount', 15, 2)->default(0);
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_lead', function ($table) {
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('lead_id');
        });

        Schema::create('lead_team', function ($table) {
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('team_id');
        });

        Schema::create('lead_documents', function ($table) {
            $table->id('lead_documents_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('document_type')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('call_status')->nullable();
            $table->timestamp('call_start_time')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('call_recordings', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('recording_file')->nullable();
            $table->string('duration')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->date('next_followup_date')->nullable();
            $table->string('followup_status')->default('Pending');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module')->nullable();
            $table->string('action')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_bank_manager_dashboard_metrics_and_filters(): void
    {
        $branchA = Branch::create(['name' => 'Chennai', 'code' => 'CHN']);
        $branchB = Branch::create(['name' => 'Madurai', 'code' => 'MDU']);
        $teamA = Team::create(['branch_id' => $branchA->id, 'name' => 'Team Alpha']);

        $superAdmin = User::create(['name' => 'Super', 'email' => 'sa@bank.test', 'password' => bcrypt('p')]);
        $superAdmin->assignRole('Super Admin');

        $manager = User::create(['name' => 'Manager', 'email' => 'bm@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branchA->id]);
        $manager->assignRole('Bank Manager');

        $staffA = User::create(['name' => 'Staff A', 'email' => 'a@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branchA->id, 'team_id' => $teamA->id]);
        $staffA->assignRole('Telecaller');

        $staffB = User::create(['name' => 'Staff B', 'email' => 'b@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branchB->id]);
        $staffB->assignRole('Telecaller');

        $stageWaiting = LeadStage::create(['name' => 'Waiting', 'sort_order' => 1, 'status' => 1]);
        $stageApproved = LeadStage::create(['name' => 'Loan Approved', 'sort_order' => 5, 'status' => 1]);
        $req4W = LeadRequirement::create(['name' => '4-Wheeler Loan', 'status' => 1]);
        $reqHeavy = LeadRequirement::create(['name' => 'Heavy Vehicle Loan', 'status' => 1]);

        $cust = Customer::create(['name' => 'Ravi', 'branch_id' => $branchA->id, 'created_by' => $staffA->id]);

        Lead::create([
            'customer_id' => $cust->customer_id,
            'branch_id' => $branchA->id,
            'team_id' => $teamA->id,
            'lead_title' => 'Car Loan',
            'lead_stage_id' => $stageWaiting->lead_stage_id,
            'lead_requirement_id' => $req4W->lead_requirements_id,
            'expected_amount' => 500000,
            'assigned_to' => $staffA->id,
            'created_by' => $staffA->id,
        ]);

        Lead::create([
            'customer_id' => $cust->customer_id,
            'branch_id' => $branchB->id,
            'lead_title' => 'Truck Loan',
            'lead_stage_id' => $stageApproved->lead_stage_id,
            'lead_requirement_id' => $reqHeavy->lead_requirements_id,
            'expected_amount' => 1200000,
            'assigned_to' => $staffB->id,
            'created_by' => $staffB->id,
        ]);

        $today = Carbon::today()->toDateString();
        CallLog::create(['user_id' => $staffA->id, 'phone' => '9000000001', 'call_status' => 'Answered', 'call_start_time' => $today . ' 10:00:00']);
        CallLog::create(['user_id' => $staffA->id, 'phone' => '9000000002', 'call_status' => 'Missed', 'call_start_time' => $today . ' 10:05:00']);
        CallLog::create(['user_id' => $staffB->id, 'phone' => '9000000003', 'call_status' => 'Answered', 'call_start_time' => $today . ' 11:00:00']);

        Followup::create(['customer_id' => $cust->customer_id, 'created_by' => $staffA->id, 'followup_status' => 'Pending', 'next_followup_date' => $today]);
        Followup::create(['customer_id' => $cust->customer_id, 'created_by' => $staffA->id, 'followup_status' => 'Pending', 'next_followup_date' => Carbon::tomorrow()->toDateString()]);
        Followup::create(['customer_id' => $cust->customer_id, 'created_by' => $staffB->id, 'followup_status' => 'Pending', 'next_followup_date' => Carbon::yesterday()->toDateString()]);

        CallRecording::create(['customer_id' => $cust->customer_id, 'created_by' => $staffA->id, 'recording_file' => 'uploads/call_recordings/test.mp3', 'duration' => '02:15']);

        $controller = new DashboardController();
        $data = $controller->buildBankDashboardData($manager, new Request());

        $this->assertSame(3, $data['summary_cards']['total_employees']); // Manager + Staff A + Staff B
        $this->assertSame(3, $data['summary_cards']['today_total_calls']);
        $this->assertSame(2, $data['summary_cards']['calls_completed']);
        $this->assertSame(75, $data['summary_cards']['daily_target']); // 3 * 25 default
        $this->assertSame(3, $data['summary_cards']['pending_followups']);
        $this->assertSame(2, $data['summary_cards']['total_loan_leads']);
        $this->assertSame(1, $data['summary_cards']['approved_loans']);
        $this->assertSame(2, $data['summary_cards']['pending_documents']);

        $this->assertSame(1, $data['followup_overview']['today']);
        $this->assertSame(1, $data['followup_overview']['upcoming']);
        $this->assertSame(1, $data['followup_overview']['overdue']);
        $this->assertCount(1, $data['recent_recordings']);

        // Filter by Branch A & Loan Type 4-Wheeler
        $filtered = $controller->buildBankDashboardData($manager, new Request([
            'branch_id' => $branchA->id,
            'loan_type_id' => $req4W->lead_requirements_id,
        ]));

        $this->assertSame(1, $filtered['summary_cards']['total_loan_leads']);
        $this->assertSame(0, $filtered['summary_cards']['approved_loans']);
        $this->assertSame(2, $filtered['summary_cards']['today_total_calls']);
        $this->assertSame(1, $filtered['summary_cards']['calls_completed']);
    }
}
