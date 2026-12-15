<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankRoleAccessControlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);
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

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('lead_title');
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

        Schema::create('call_logs', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('call_status')->nullable();
            $table->timestamp('created_at')->nullable();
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

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('followup_status')->default('Pending');
            $table->timestamps();
            $table->softDeletes();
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

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module')->nullable();
            $table->string('action')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    private function makeUser(string $email, string $roleName, ?int $branchId = null, ?int $teamId = null): User
    {
        $user = User::create([
            'name' => explode('@', $email)[0],
            'email' => $email,
            'password' => bcrypt('password'),
            'branch_id' => $branchId,
            'team_id' => $teamId,
        ]);
        $user->assignRole($roleName);
        return $user;
    }

    public function test_bank_roles_and_permissions_are_seeded_without_overwriting_existing_roles(): void
    {
        $existingRole = Role::create(['name' => 'sales team', 'guard_name' => 'web']);
        $existingRole->givePermissionTo('proposals.view');

        $this->seed(BankRolePermissionSeeder::class);

        foreach (['Super Admin', 'Bank Admin', 'Bank Manager', 'Team Leader', 'Telecaller', 'HR'] as $roleName) {
            $this->assertDatabaseHas('roles', ['name' => $roleName]);
        }

        $this->assertTrue($existingRole->fresh()->hasPermissionTo('proposals.view'));

        $hr = Role::where('name', 'HR')->first();
        $this->assertTrue($hr->hasPermissionTo('attendance.view'));
        $this->assertTrue($hr->hasPermissionTo('leaves.approve'));
        $this->assertTrue($hr->hasPermissionTo('salary.view'));
        $this->assertFalse($hr->hasPermissionTo('leads.view'));
        $this->assertFalse($hr->hasPermissionTo('call-recordings.view'));
        $this->assertFalse($hr->hasPermissionTo('followups.view'));

        $tl = Role::where('name', 'Team Leader')->first();
        $this->assertTrue($tl->hasPermissionTo('leads.view'));
        $this->assertFalse($tl->hasPermissionTo('salary.view'));

        $bm = Role::where('name', 'Bank Manager')->first();
        $this->assertTrue($bm->hasPermissionTo('branches.edit'));
        $this->assertTrue($bm->hasPermissionTo('teams.edit'));
        $this->assertTrue($bm->hasPermissionTo('leads.view'));
        $this->assertTrue($bm->hasPermissionTo('salary.view'));
    }

    public function test_bank_manager_team_leader_and_telecaller_data_scoping(): void
    {
        $branchA = Branch::create(['name' => 'Branch A', 'code' => 'BRA']);
        $branchB = Branch::create(['name' => 'Branch B', 'code' => 'BRB']);
        $branchC = Branch::create(['name' => 'Branch C', 'code' => 'BRC']);

        $teamA1 = Team::create(['branch_id' => $branchA->id, 'name' => 'Team A1']);
        $teamA2 = Team::create(['branch_id' => $branchA->id, 'name' => 'Team A2']);
        $teamC1 = Team::create(['branch_id' => $branchC->id, 'name' => 'Team C1']);

        $superAdmin = $this->makeUser('super@bank.test', 'Super Admin');
        // Bank Admin is NOT unrestricted via isAdmin(); uses assigned permissions & scoping
        $bankAdmin = $this->makeUser('bankadmin@bank.test', 'Bank Admin', $branchA->id);

        // Bank Manager has unrestricted access across all branches, teams, staff, and modules
        $bankManager = $this->makeUser('bm@bank.test', 'Bank Manager', $branchA->id);
        DB::table('branch_user')->insert([
            ['branch_id' => $branchA->id, 'user_id' => $bankManager->id, 'is_primary' => true],
        ]);

        $teamLeaderA1 = $this->makeUser('tl-a1@bank.test', 'Team Leader', $branchA->id, $teamA1->id);
        $telecallerA1 = $this->makeUser('tc-a1@bank.test', 'Telecaller', $branchA->id, $teamA1->id);
        $telecallerA2 = $this->makeUser('tc-a2@bank.test', 'Telecaller', $branchA->id, $teamA2->id);
        $telecallerB1 = $this->makeUser('tc-b1@bank.test', 'Telecaller', $branchB->id);
        $telecallerC1 = $this->makeUser('tc-c1@bank.test', 'Telecaller', $branchC->id, $teamC1->id);

        $this->assertFalse($bankAdmin->isAdmin());
        $this->assertTrue($bankManager->isAdmin());
        $this->assertTrue($bankManager->isBankManager());
        $this->assertTrue($teamLeaderA1->isTeamLeader());
        $this->assertTrue($telecallerA1->isTelecaller());
        $this->assertNull($bankManager->accessibleBranchIds());
        $this->assertNull($bankManager->accessibleTeamIds());
        $this->assertNull($bankManager->scopedStaffIds());
        $this->assertTrue($bankManager->can('proposals.view'));
        $this->assertTrue($bankManager->can('roles.delete'));

        // Customers, Leads, CallLogs, CallRecordings, Followups, LeadDocuments across all branches
        $custA1 = Customer::create(['branch_id' => $branchA->id, 'team_id' => $teamA1->id, 'name' => 'Cust A1', 'created_by' => $telecallerA1->id]);
        $custC1 = Customer::create(['branch_id' => $branchC->id, 'team_id' => $teamC1->id, 'name' => 'Cust C1', 'created_by' => $telecallerC1->id]);

        $leadA1 = Lead::create([
            'customer_id' => $custA1->customer_id,
            'branch_id' => $branchA->id,
            'team_id' => $teamA1->id,
            'lead_title' => '4-Wheeler Loan A1',
            'assigned_to' => $telecallerA1->id,
            'created_by' => $telecallerA1->id,
        ]);
        $leadA2 = Lead::create([
            'branch_id' => $branchA->id,
            'team_id' => $teamA2->id,
            'lead_title' => 'Heavy Vehicle Loan A2',
            'assigned_to' => $telecallerA2->id,
            'created_by' => $telecallerA2->id,
        ]);
        $leadB1 = Lead::create([
            'branch_id' => $branchB->id,
            'lead_title' => 'Used Vehicle Loan B1',
            'assigned_to' => $telecallerB1->id,
            'created_by' => $telecallerB1->id,
        ]);
        $leadC1 = Lead::create([
            'customer_id' => $custC1->customer_id,
            'branch_id' => $branchC->id,
            'team_id' => $teamC1->id,
            'lead_title' => 'Branch C Lead',
            'assigned_to' => $telecallerC1->id,
            'created_by' => $telecallerC1->id,
        ]);

        // Call logs
        $callA1 = CallLog::create(['lead_id' => $leadA1->lead_id, 'user_id' => $telecallerA1->id, 'phone' => '9000000001', 'call_status' => 'Answered']);
        $callA2 = CallLog::create(['lead_id' => $leadA2->lead_id, 'user_id' => $telecallerA2->id, 'phone' => '9000000002', 'call_status' => 'Answered']);
        $callB1 = CallLog::create(['lead_id' => $leadB1->lead_id, 'user_id' => $telecallerB1->id, 'phone' => '9000000003', 'call_status' => 'Answered']);
        $callC1 = CallLog::create(['lead_id' => $leadC1->lead_id, 'user_id' => $telecallerC1->id, 'phone' => '9000000004', 'call_status' => 'Answered']);

        // Call recordings & Lead documents
        $recA1 = CallRecording::create(['lead_id' => $leadA1->lead_id, 'created_by' => $telecallerA1->id, 'recording_file' => 'a1.mp3']);
        $recC1 = CallRecording::create(['lead_id' => $leadC1->lead_id, 'created_by' => $telecallerC1->id, 'recording_file' => 'c1.mp3']);
        $docA1 = LeadDocument::create(['lead_id' => $leadA1->lead_id, 'uploaded_by' => $telecallerA1->id, 'document_type' => 'Aadhaar']);
        $docC1 = LeadDocument::create(['lead_id' => $leadC1->lead_id, 'uploaded_by' => $telecallerC1->id, 'document_type' => 'PAN']);

        // Followups (including forwarded followup to telecallerA1)
        $fuA1 = Followup::create(['lead_id' => $leadA1->lead_id, 'created_by' => $telecallerA1->id]);
        $fuForwarded = Followup::create(['lead_id' => $leadA2->lead_id, 'created_by' => $telecallerA2->id, 'forward_to' => $telecallerA1->id]);
        $fuC1 = Followup::create(['lead_id' => $leadC1->lead_id, 'created_by' => $telecallerC1->id]);

        // Super Admin & Bank Manager see ALL records across all 6 models
        foreach ([$superAdmin, $bankManager] as $unrestrictedUser) {
            $this->assertCount(2, Customer::forUser($unrestrictedUser)->get());
            $this->assertCount(4, Lead::forUser($unrestrictedUser)->get());
            $this->assertCount(4, CallLog::forUser($unrestrictedUser)->get());
            $this->assertCount(2, CallRecording::forUser($unrestrictedUser)->get());
            $this->assertCount(3, Followup::forUser($unrestrictedUser)->get());
            $this->assertCount(2, LeadDocument::forUser($unrestrictedUser)->get());
        }

        // Team Leader A1 sees Team A1 only
        $this->assertEqualsCanonicalizing(
            [$leadA1->lead_id],
            Lead::forUser($teamLeaderA1)->pluck('lead_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$callA1->call_id],
            CallLog::forUser($teamLeaderA1)->pluck('call_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$recA1->call_id],
            CallRecording::forUser($teamLeaderA1)->pluck('call_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$docA1->lead_documents_id],
            LeadDocument::forUser($teamLeaderA1)->pluck('lead_documents_id')->all()
        );

        // Telecaller A1 sees own/assigned leads, own calls, and own/forwarded followups
        $this->assertEqualsCanonicalizing(
            [$leadA1->lead_id],
            Lead::forUser($telecallerA1)->pluck('lead_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$callA1->call_id],
            CallLog::forUser($telecallerA1)->pluck('call_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$fuA1->followups_id, $fuForwarded->followups_id],
            Followup::forUser($telecallerA1)->pluck('followups_id')->all()
        );
        $this->assertNotContains($fuC1->followups_id, Followup::forUser($telecallerA1)->pluck('followups_id')->all());
        $this->assertNotContains($recC1->call_id, CallRecording::forUser($telecallerA1)->pluck('call_id')->all());
        $this->assertNotContains($docC1->lead_documents_id, LeadDocument::forUser($telecallerA1)->pluck('lead_documents_id')->all());
    }
}
