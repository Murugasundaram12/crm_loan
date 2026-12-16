<?php

namespace Tests\Feature;

use App\Http\Controllers\BankLoanReportController;
use App\Http\Controllers\DailyTargetController;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\BankLoanCategorySeeder;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BankLoanReportsTest extends TestCase
{
    private BankLoanReportController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

        $this->createMinimalSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);
        $this->seed(BankLoanCategorySeeder::class);

        // Reserve ID 1 so test users do not match User::isAdmin() ($this->id === 1)
        $this->createUserWithRole('Super Admin', 'system.admin@example.com');

        $this->controller = app(BankLoanReportController::class);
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
            $table->timestamps();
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
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_log_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('call_status')->nullable();
            $table->dateTime('call_start_time')->nullable();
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

    private function createUserWithRole(string $roleName, string $email, array $attributes = []): User
    {
        $user = User::create(array_merge([
            'name' => ucfirst(explode('@', $email)[0]),
            'email' => $email,
            'password' => bcrypt('password'),
            'status' => 1,
        ], $attributes));

        $role = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        $user->assignRole($role);

        return $user;
    }

    public function test_category_status_and_approved_debited_reports_calculate_accurate_totals_and_filters(): void
    {
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm@example.com');
        $branchA = Branch::create(['name' => 'Branch A', 'status' => 1]);
        $branchB = Branch::create(['name' => 'Branch B', 'status' => 1]);
        $teamA = Team::create(['name' => 'Team A', 'branch_id' => $branchA->id, 'status' => 1]);
        $empA = $this->createUserWithRole('Telecaller', 'empa@example.com', ['branch_id' => $branchA->id, 'team_id' => $teamA->id]);

        $waiting = LeadStage::create(['name' => 'Waiting', 'sort_order' => 1, 'status' => 1]);
        $approved = LeadStage::create(['name' => 'Loan Approved', 'sort_order' => 5, 'status' => 1]);
        $debited = LeadStage::create(['name' => 'Loan Debited', 'sort_order' => 6, 'status' => 1]);

        $fourWheeler = LeadRequirement::where('name', '4-Wheeler Loan')->firstOrFail();
        $heavyVehicle = LeadRequirement::where('name', 'Heavy Vehicle Loan')->firstOrFail();

        $lead1 = Lead::create([
            'customer_name' => 'Customer 1',
            'mobile' => '9000000001',
            'branch_id' => $branchA->id,
            'team_id' => $teamA->id,
            'assigned_to' => $empA->id,
            'created_by' => $empA->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $approved->lead_stage_id,
            'expected_amount' => 500000,
            'approved_amount' => 450000,
            'debited_amount' => 200000,
        ]);
        $lead1->created_at = '2026-12-10 10:00:00';
        $lead1->save();

        $lead2 = Lead::create([
            'customer_name' => 'Customer 2',
            'mobile' => '9000000002',
            'branch_id' => $branchB->id,
            'assigned_to' => $empA->id,
            'created_by' => $empA->id,
            'lead_requirement_id' => $heavyVehicle->lead_requirements_id,
            'lead_stage_id' => $debited->lead_stage_id,
            'expected_amount' => 1000000,
            'approved_amount' => 900000,
            'debited_amount' => 900000,
        ]);
        $lead2->created_at = '2026-12-12 10:00:00';
        $lead2->save();

        $lead3 = Lead::create([
            'customer_name' => 'Customer 3',
            'mobile' => '9000000003',
            'branch_id' => $branchA->id,
            'team_id' => $teamA->id,
            'assigned_to' => $empA->id,
            'created_by' => $empA->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $waiting->lead_stage_id,
            'expected_amount' => 300000,
        ]);
        $lead3->created_at = '2026-12-15 10:00:00';
        $lead3->save();

        $catReport = $this->controller->loanCategoryReport($bankManager, new Request());
        $this->assertEquals(3, $catReport['summary']['total_leads']);
        $this->assertEquals(1800000.0, $catReport['summary']['requested_amount']);
        $this->assertEquals(1350000.0, $catReport['summary']['approved_amount']);
        $this->assertEquals(1100000.0, $catReport['summary']['debited_amount']);
        $this->assertEquals(250000.0, $catReport['summary']['pending_amount']);

        // Date + branch + loan_type filter
        $filteredCat = $this->controller->loanCategoryReport($bankManager, new Request([
            'from_date' => '2026-12-09',
            'to_date' => '2026-12-11',
            'branch_id' => $branchA->id,
            'loan_type_id' => $fourWheeler->lead_requirements_id,
        ]));
        $this->assertEquals(1, $filteredCat['summary']['total_leads']);
        $this->assertEquals(450000.0, $filteredCat['summary']['approved_amount']);

        // Status report
        $statusReport = $this->controller->loanStatusReport($bankManager, new Request([
            'loan_status_id' => $approved->lead_stage_id,
        ]));
        $this->assertEquals(1, $statusReport['summary']['total_leads']);
        $this->assertEquals('Loan Approved', $statusReport['rows'][0]['stage_name']);

        // Approved/Debited report excludes Waiting lead
        $approvedDebited = $this->controller->approvedDebitedReport($bankManager, new Request());
        $this->assertEquals(2, $approvedDebited['summary']['total_leads']);
        $this->assertEquals(1350000.0, $approvedDebited['summary']['total_approved']);
        $this->assertEquals(1100000.0, $approvedDebited['summary']['total_debited']);
        $this->assertEquals(250000.0, $approvedDebited['summary']['total_pending']);
    }

    public function test_document_pending_report_handles_duplicates_unrelated_uploads_and_category_requirements(): void
    {
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.doc@example.com');
        $fourWheeler = LeadRequirement::where('name', '4-Wheeler Loan')->firstOrFail();
        $personal = LeadRequirement::create(['name' => 'Personal Loan', 'status' => 1]);

        // Vehicle loan lead with duplicate Aadhaar + unrelated "Other Required Documents"
        $incompleteVehicleLead = Lead::create([
            'customer_name' => 'Incomplete Vehicle',
            'mobile' => '9111111111',
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
        ]);
        LeadDocument::create(['lead_id' => $incompleteVehicleLead->lead_id, 'document_type' => 'Aadhaar']);
        LeadDocument::create(['lead_id' => $incompleteVehicleLead->lead_id, 'document_type' => 'Aadhaar']);
        LeadDocument::create(['lead_id' => $incompleteVehicleLead->lead_id, 'document_type' => 'Other Required Documents']);

        // Non-vehicle lead with all 4 base documents complete
        $completePersonalLead = Lead::create([
            'customer_name' => 'Complete Personal',
            'mobile' => '9222222222',
            'lead_requirement_id' => $personal->lead_requirements_id,
        ]);
        foreach (['Aadhaar', 'PAN', 'Address Proof', 'Bank Statements'] as $docType) {
            LeadDocument::create(['lead_id' => $completePersonalLead->lead_id, 'document_type' => $docType]);
        }

        $report = $this->controller->documentPendingReport($bankManager, new Request());

        $this->assertEquals(2, $report['summary']['total_checked_leads']);
        $this->assertEquals(1, $report['summary']['pending_leads_count']);
        $this->assertEquals(1, $report['summary']['complete_leads_count']);
        $this->assertEquals(4, $report['summary']['total_missing_documents']);

        $row = $report['rows'][0];
        $this->assertEquals($incompleteVehicleLead->lead_id, $row['lead_id']);
        $this->assertEquals(5, $row['required_count']);
        $this->assertEquals(1, $row['uploaded_required_count']);
        $this->assertEquals(['PAN', 'Address Proof', 'Bank Statements', 'Vehicle Documents'], $row['missing_documents']);
    }

    public function test_team_leader_and_telecaller_cannot_bypass_scope_via_filters(): void
    {
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 1]);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 1]);
        $team1 = Team::create(['name' => 'Team 1', 'branch_id' => $branch1->id, 'status' => 1]);
        $team2 = Team::create(['name' => 'Team 2', 'branch_id' => $branch2->id, 'status' => 1]);

        $tl1 = $this->createUserWithRole('Team Leader', 'tl1@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $team1->update(['leader_id' => $tl1->id]);

        $tc1 = $this->createUserWithRole('Telecaller', 'tc1@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $tc2 = $this->createUserWithRole('Telecaller', 'tc2@example.com', ['branch_id' => $branch2->id, 'team_id' => $team2->id]);

        Lead::create([
            'customer_name' => 'Team 1 Lead',
            'branch_id' => $branch1->id,
            'team_id' => $team1->id,
            'assigned_to' => $tc1->id,
            'created_by' => $tc1->id,
            'expected_amount' => 100000,
        ]);

        Lead::create([
            'customer_name' => 'Team 2 Lead',
            'branch_id' => $branch2->id,
            'team_id' => $team2->id,
            'assigned_to' => $tc2->id,
            'created_by' => $tc2->id,
            'expected_amount' => 900000,
        ]);

        // Team Leader tries to filter by Branch 2 / Team 2 / Telecaller 2 -> must see 0 leads, never leak Team 2
        $tlCrossAttempt = $this->controller->loanCategoryReport($tl1, new Request([
            'branch_id' => $branch2->id,
            'team_id' => $team2->id,
            'employee_id' => $tc2->id,
        ]));
        $this->assertEquals(0, $tlCrossAttempt['summary']['total_leads']);

        // Team Leader unfiltered sees only Team 1
        $tlOwn = $this->controller->loanCategoryReport($tl1, new Request());
        $this->assertEquals(1, $tlOwn['summary']['total_leads']);
        $this->assertEquals(100000.0, $tlOwn['summary']['requested_amount']);

        // Telecaller tries to filter by Team 2 / Telecaller 2 -> must see 0 leads
        $tcCrossAttempt = $this->controller->loanStatusReport($tc1, new Request([
            'employee_id' => $tc2->id,
        ]));
        $this->assertEquals(0, $tcCrossAttempt['summary']['total_leads']);

        // Scoped filter dropdown options for Team Leader
        $options = $this->controller->scopedFilterOptions($tl1);
        $this->assertEquals([$team1->id], $options['teams']->pluck('id')->all());
        $this->assertFalse($options['employees']->pluck('id')->contains($tc2->id));
    }

    public function test_target_achievement_report_reuses_service_and_preserves_daily_target_controller(): void
    {
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.target@example.com');
        $staff = $this->createUserWithRole('Telecaller', 'staff.target@example.com', ['daily_call_target' => 20]);

        CallLog::create([
            'user_id' => $staff->id,
            'call_status' => 'Answered',
            'call_start_time' => '2026-12-16 10:00:00',
        ]);
        CallLog::create([
            'user_id' => $staff->id,
            'call_status' => 'Completed',
            'call_start_time' => '2026-12-16 11:00:00',
        ]);

        $req = new Request([
            'from_date' => '2026-12-16',
            'to_date' => '2026-12-16',
            'employee_id' => $staff->id,
        ]);

        $report = $this->controller->targetAchievementReport($bankManager, $req);
        $directControllerReport = app(DailyTargetController::class)->buildTargetReport($bankManager, $req);

        $this->assertEquals($directControllerReport['summary'], $report['summary']);
        $this->assertEquals(20, $report['rows'][0]['daily_target']);
        $this->assertEquals(2, $report['rows'][0]['completed_calls']);
        $this->assertEquals(18, $report['rows'][0]['pending_calls']);
        $this->assertEquals(10.0, $report['rows'][0]['achievement']);
    }

    public function test_hr_cannot_access_bank_loan_reports_without_permission(): void
    {
        $hr = $this->createUserWithRole('HR', 'hr.report@example.com');

        $this->expectException(HttpException::class);
        try {
            $this->controller->loanCategoryReport($hr, new Request());
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
            throw $e;
        }
    }

    public function test_csv_and_pdf_exports_preserve_filters_and_handle_empty_results(): void
    {
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.export@example.com');
        $branchA = Branch::create(['name' => 'Branch A', 'status' => 1]);
        $branchB = Branch::create(['name' => 'Branch B', 'status' => 1]);
        $fourWheeler = LeadRequirement::where('name', '4-Wheeler Loan')->firstOrFail();
        $approved = LeadStage::create(['name' => 'Loan Approved', 'sort_order' => 5, 'status' => 1]);

        Lead::create([
            'customer_name' => 'Export Match Customer',
            'mobile' => '9888888881',
            'branch_id' => $branchA->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $approved->lead_stage_id,
            'expected_amount' => 400000,
            'approved_amount' => 350000,
            'debited_amount' => 100000,
        ]);

        Lead::create([
            'customer_name' => 'Export Excluded Customer',
            'mobile' => '9888888882',
            'branch_id' => $branchB->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $approved->lead_stage_id,
            'expected_amount' => 700000,
            'approved_amount' => 600000,
            'debited_amount' => 600000,
        ]);

        $csvRes = $this->actingAs($bankManager, 'web')
            ->get('/admin/loan-reports/export-csv?report=approved&branch_id=' . $branchA->id);

        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('Export Match Customer', $csvContent);
        $this->assertStringNotContainsString('Export Excluded Customer', $csvContent);

        $pdfRes = $this->actingAs($bankManager, 'web')
            ->get('/admin/loan-reports/export-pdf?report=approved&branch_id=' . $branchA->id);

        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        // Empty report export (CSV & PDF)
        $emptyCsv = $this->actingAs($bankManager, 'web')
            ->get('/admin/loan-reports/export-csv?report=approved&from_date=2099-01-01&to_date=2099-01-02');
        $emptyCsv->assertStatus(200);
        $this->assertStringContainsString('No records found for the selected filters.', $emptyCsv->streamedContent());

        $emptyPdf = $this->actingAs($bankManager, 'web')
            ->get('/admin/loan-reports/export-pdf?report=approved&from_date=2099-01-01&to_date=2099-01-02');
        $emptyPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $emptyPdf->headers->get('Content-Type'));
    }

    public function test_exports_enforce_team_leader_telecaller_and_hr_permissions(): void
    {
        $branch1 = Branch::create(['name' => 'Branch 1', 'status' => 1]);
        $branch2 = Branch::create(['name' => 'Branch 2', 'status' => 1]);
        $team1 = Team::create(['name' => 'Team 1', 'branch_id' => $branch1->id, 'status' => 1]);
        $team2 = Team::create(['name' => 'Team 2', 'branch_id' => $branch2->id, 'status' => 1]);

        $tl1 = $this->createUserWithRole('Team Leader', 'tl1.exp@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $team1->update(['leader_id' => $tl1->id]);

        $tc1 = $this->createUserWithRole('Telecaller', 'tc1.exp@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $tc2 = $this->createUserWithRole('Telecaller', 'tc2.exp@example.com', ['branch_id' => $branch2->id, 'team_id' => $team2->id]);
        $hr  = $this->createUserWithRole('HR', 'hr.exp@example.com');

        $approved = LeadStage::create(['name' => 'Loan Approved', 'sort_order' => 5, 'status' => 1]);

        Lead::create([
            'customer_name' => 'Team1 Own Lead',
            'branch_id' => $branch1->id,
            'team_id' => $team1->id,
            'assigned_to' => $tc1->id,
            'created_by' => $tc1->id,
            'lead_stage_id' => $approved->lead_stage_id,
            'approved_amount' => 100000,
        ]);

        Lead::create([
            'customer_name' => 'Team2 Secret Lead',
            'branch_id' => $branch2->id,
            'team_id' => $team2->id,
            'assigned_to' => $tc2->id,
            'created_by' => $tc2->id,
            'lead_stage_id' => $approved->lead_stage_id,
            'approved_amount' => 500000,
        ]);

        // Team Leader export must never contain Team 2 Secret Lead
        $tlCsv = $this->actingAs($tl1, 'web')
            ->get('/admin/loan-reports/export-csv?report=approved&team_id=' . $team2->id);
        $tlCsv->assertStatus(200);
        $this->assertStringNotContainsString('Team2 Secret Lead', $tlCsv->streamedContent());

        // Telecaller export must never contain Team 2 Secret Lead
        $this->flushSession();
        $tcCsv = $this->actingAs($tc1, 'web')
            ->get('/admin/loan-reports/export-csv?report=approved&employee_id=' . $tc2->id);
        $tcCsv->assertStatus(200);
        $this->assertStringNotContainsString('Team2 Secret Lead', $tcCsv->streamedContent());

        // HR without permission receives 403
        $this->flushSession();
        $this->actingAs($hr, 'web')->getJson('/admin/loan-reports')->assertStatus(403);
        $this->actingAs($hr, 'web')->getJson('/admin/loan-reports/export-csv')->assertStatus(403);
        $this->actingAs($hr, 'web')->getJson('/admin/loan-reports/export-pdf')->assertStatus(403);
    }

    public function test_report_blade_views_render_all_five_tabs_with_selected_filters_and_scoping(): void
    {
        if (!Schema::hasTable('general_settings')) {
            Schema::create('general_settings', function ($table) {
                $table->id();
                $table->string('app_name')->nullable();
                $table->string('logo')->nullable();
                $table->string('favicon')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function ($table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->string('notifiable_type');
                $table->unsignedBigInteger('notifiable_id');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.ui@example.com');
        $branch1 = Branch::create(['name' => 'UI Branch 1', 'status' => 1]);
        $branch2 = Branch::create(['name' => 'UI Branch 2', 'status' => 1]);
        $team1 = Team::create(['name' => 'UI Team 1', 'branch_id' => $branch1->id, 'status' => 1]);
        $team2 = Team::create(['name' => 'UI Team 2', 'branch_id' => $branch2->id, 'status' => 1]);

        $tl1 = $this->createUserWithRole('Team Leader', 'tl1.ui@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $team1->update(['leader_id' => $tl1->id]);

        $tc1 = $this->createUserWithRole('Telecaller', 'tc1.ui@example.com', ['branch_id' => $branch1->id, 'team_id' => $team1->id]);
        $tc2 = $this->createUserWithRole('Telecaller', 'tc2.ui@example.com', ['branch_id' => $branch2->id, 'team_id' => $team2->id]);

        $fourWheeler = LeadRequirement::where('name', '4-Wheeler Loan')->firstOrFail();
        $approved = LeadStage::create(['name' => 'Loan Approved', 'sort_order' => 5, 'status' => 1]);

        Lead::create([
            'customer_name' => 'UI Visible Lead',
            'mobile' => '9777777771',
            'branch_id' => $branch1->id,
            'team_id' => $team1->id,
            'assigned_to' => $tc1->id,
            'created_by' => $tc1->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $approved->lead_stage_id,
            'expected_amount' => 500000,
            'approved_amount' => 450000,
            'debited_amount' => 150000,
        ]);

        Lead::create([
            'customer_name' => 'UI Hidden Lead',
            'mobile' => '9777777772',
            'branch_id' => $branch2->id,
            'team_id' => $team2->id,
            'assigned_to' => $tc2->id,
            'created_by' => $tc2->id,
            'lead_requirement_id' => $fourWheeler->lead_requirements_id,
            'lead_stage_id' => $approved->lead_stage_id,
            'expected_amount' => 900000,
            'approved_amount' => 800000,
            'debited_amount' => 800000,
        ]);

        $tabAssertions = [
            'category'  => ['Category', 'Lead Count', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
            'status'    => ['Loan Status', 'Lead Count', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
            'documents' => ['Lead Reference', 'Customer', 'Loan Category', 'Employee', 'Missing Documents'],
            'approved'  => ['Lead Reference', 'Customer', 'Branch', 'Employee', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
            'targets'   => ['Employee', 'Branch', 'Team', 'Daily Target', 'Actual Calls', 'Achievement Percentage'],
        ];

        foreach ($tabAssertions as $tab => $headers) {
            $res = $this->actingAs($bankManager, 'web')
                ->get('/admin/loan-reports?report=' . $tab . '&branch_id=' . $branch1->id . '&loan_type_id=' . $fourWheeler->lead_requirements_id);
            $res->assertStatus(200);
            foreach ($headers as $header) {
                $res->assertSee($header);
            }
            $res->assertSee('Export CSV');
            $res->assertSee('Export PDF');
        }

        // Team Leader sees UI Visible Lead on approved tab and never sees UI Hidden Lead or UI Team 2
        $this->flushSession();
        $tlRes = $this->actingAs($tl1, 'web')->get('/admin/loan-reports?report=approved');
        $tlRes->assertStatus(200);
        $tlRes->assertSee('UI Visible Lead');
        $tlRes->assertDontSee('UI Hidden Lead');
        $tlRes->assertDontSee('UI Team 2');

        // Telecaller sees own lead only
        $this->flushSession();
        $tcRes = $this->actingAs($tc1, 'web')->get('/admin/loan-reports?report=approved');
        $tcRes->assertStatus(200);
        $tcRes->assertSee('UI Visible Lead');
        $tcRes->assertDontSee('UI Hidden Lead');
    }
}
