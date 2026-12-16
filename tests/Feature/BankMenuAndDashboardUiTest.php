<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\StaffAuthController;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankMenuAndDashboardUiTest extends TestCase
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
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teams', function ($table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('general_settings', function ($table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('logo')->nullable();
            $table->string('favicon')->nullable();
            $table->tinyInteger('salary')->default(0);
            $table->timestamps();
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

    public function test_sidebar_and_mobile_menus_hide_unwanted_ezecrm_modules_and_keep_bank_modules(): void
    {
        $bm = User::create(['name' => 'BM', 'email' => 'bm@bank.test', 'password' => bcrypt('p')]);
        $bm->assignRole('Bank Manager');

        $hr = User::create(['name' => 'HR', 'email' => 'hr@bank.test', 'password' => bcrypt('p')]);
        $hr->assignRole('HR');

        $tc = User::create(['name' => 'TC', 'email' => 'tc@bank.test', 'password' => bcrypt('p')]);
        $tc->assignRole('Telecaller');

        // 1. Sidebar HTML for Bank Manager
        $this->actingAs($bm);
        $sidebarHtml = view('layouts.sidebar')->render();

        foreach (['Leads', 'Follow-ups', 'Call Logs', 'Call Recordings', 'Daily Call Targets', 'Settings', 'Audit Logs'] as $kept) {
            $this->assertStringContainsString($kept, $sidebarHtml);
        }
        foreach (['Coordination', 'Demo Process', 'Sale Closed', 'Credit Requests', 'Payments', 'Proposals', 'Templates', 'Pending Work', 'Daily Learning', 'Extra Work', 'Commitment'] as $hidden) {
            $this->assertStringNotContainsString('>' . $hidden . '<', $sidebarHtml);
        }

        // 2. Sidebar HTML for HR (has Attendance/Staff, no Leads)
        $this->actingAs($hr);
        $hrSidebar = view('layouts.sidebar')->render();
        $this->assertStringContainsString('Attendance', $hrSidebar);
        $this->assertStringNotContainsString('>Leads<', $hrSidebar);

        // 3. Mobile API menuAccess for Bank Manager & Telecaller
        $authCtrl = new StaffAuthController();
        foreach ([$bm, $tc, $hr] as $u) {
            $req = Request::create('/api/v1/staff/menu-access', 'GET');
            $req->setUserResolver(fn () => $u);
            $res = json_decode($authCtrl->menuAccess($req)->getContent(), true);

            $this->assertTrue($res['status']);
            foreach (['coordinations', 'demo_processes', 'sale_closed', 'credit_requests', 'payments', 'proposals', 'templates', 'pending_works', 'daily_learnings', 'extra_works', 'commitments'] as $hiddenKey) {
                $this->assertFalse($res['menu_access'][$hiddenKey], "Expected {$hiddenKey} to be false for {$u->email}");
            }
            $this->assertTrue($res['menu_access']['dashboard']);
        }

        // 4. Explicit config('app.bank_loan_crm') defaults to true and can toggle legacy menus
        $this->assertTrue(config('app.bank_loan_crm'));
        config(['app.bank_loan_crm' => false]);
        $this->actingAs($bm);
        $this->assertStringContainsString('Sale Closed', view('layouts.sidebar')->render());
        $req = Request::create('/api/v1/staff/menu-access', 'GET');
        $req->setUserResolver(fn () => $bm);
        $legacyRes = json_decode($authCtrl->menuAccess($req)->getContent(), true);
        $this->assertTrue($legacyRes['menu_access']['sale_closed']);

        // 5. RoleController Add Role hides legacy module permissions in Bank Loan CRM mode
        config(['app.bank_loan_crm' => true]);
        $roleCtrl = new \App\Http\Controllers\RoleController();
        $roleAddView = $roleCtrl->add(Request::create('/admin/add_role', 'GET'));
        $permNames = $roleAddView->getData()['permissions']->pluck('name')->all();
        $this->assertContains('leads.view', $permNames);
        $this->assertContains('call-recordings.view', $permNames);
        $this->assertNotContains('credit-requests.view', $permNames);
        $this->assertNotContains('coordinations.view', $permNames);
        $this->assertNotContains('commitments.view', $permNames);
        $this->assertNotContains('daily-learnings.view', $permNames);
        $this->assertNotContains('proposals.view', $permNames);
    }

    public function test_dashboard_hides_sale_closed_chart_for_bank_roles_only(): void
    {
        $bm = User::create(['name' => 'BM', 'email' => 'bm2@bank.test', 'password' => bcrypt('p')]);
        $bm->assignRole('Bank Manager');

        $salesRole = Role::create(['name' => 'sales team', 'guard_name' => 'web']);
        $salesRole->givePermissionTo(['dashboard.view', 'leads.view']);
        $legacySales = User::create(['name' => 'Sales', 'email' => 'sales@legacy.test', 'password' => bcrypt('p')]);
        $legacySales->assignRole($salesRole);

        $viewData = [
            'callsSummary'          => ['period_label' => 'Today'],
            'recentCustomers'       => collect(),
            'recentLeads'           => collect(),
            'popularRequirements'   => collect(),
            'saleClosedChart'       => ['period_label' => 'This Month', 'total_closed_count' => 0],
            'bankDashboard'         => [
                'filters'              => ['date' => date('Y-m-d')],
                'filter_options'       => ['branches' => collect(), 'teams' => collect(), 'employees' => collect(), 'loan_types' => collect(), 'loan_statuses' => collect()],
                'summary_cards'        => ['total_employees' => 1, 'today_total_calls' => 0, 'daily_target' => 25, 'calls_completed' => 0, 'pending_followups' => 0, 'total_loan_leads' => 0, 'approved_loans' => 0, 'pending_documents' => 0],
                'employee_performance' => [],
                'loan_status_overview' => [],
                'followup_overview'    => ['today' => 0, 'upcoming' => 0, 'overdue' => 0, 'pending' => 0],
                'recent_recordings'    => collect(),
            ],
        ];

        $this->actingAs($bm);
        $bmHtml = view('dashboard', $viewData)->render();
        $this->assertStringContainsString('bank-manager-dashboard', $bmHtml);
        $this->assertStringNotContainsString('Sale Closed Performance', $bmHtml);

        $this->actingAs($legacySales);
        $salesHtml = view('dashboard', $viewData)->render();
        $this->assertStringContainsString('Sale Closed Performance', $salesHtml);
    }
}
