<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CallLog;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffCustomerLeadVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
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

        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('branches', function ($table) {
            $table->id();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('teams', function ($table) {
            $table->id();
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->softDeletes();
        });

        Schema::create('customers', function ($table) {
            $table->id('customer_id');
            $table->string('name');
            $table->string('mobile');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('owner_by')->nullable();
            $table->unsignedBigInteger('assign_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('lead_title');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('to_user_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_staff_see_only_their_own_leads_and_followups_and_super_admin_sees_all(): void
    {
        $salesTeamRoleId = $this->createRole('Sales Team');
        $otherRoleId = $this->createRole('Other Role');

        $salesCreator = $this->createUser('sales-creator@example.test');
        $this->assignRole($salesCreator, $salesTeamRoleId);

        $otherCreator = $this->createUser('other-creator@example.test');
        $this->assignRole($otherCreator, $otherRoleId);

        $salesViewer = $this->createUser('sales-viewer@example.test');
        $this->assignRole($salesViewer, $salesTeamRoleId);

        $otherViewer = $this->createUser('other-viewer@example.test');
        $this->assignRole($otherViewer, $otherRoleId);

        $salesPeer = $this->createUser('sales-peer@example.test');
        $this->assignRole($salesPeer, $salesTeamRoleId);

        $salesCustomerId = $this->createCustomer('Sales Staff Customer', '9000000001', $salesViewer->id);
        $otherCustomerId = $this->createCustomer('Other Staff Customer', '9000000002', $otherViewer->id);
        $assignedToSalesId = $this->createCustomer('Assigned To Sales', '9000000003', $otherCreator->id, $salesViewer->id);
        $assignorOnlyId = $this->createCustomer('Assignor Only', '9000000004', $otherCreator->id, null, $salesViewer->id);
        $salesPeerCustomerId = $this->createCustomer('Sales Peer Customer', '9000000005', $salesPeer->id);
        $uncreatedCustomerId = $this->createCustomer('Unattributed Customer', '9000000006');

        $salesLeadId = $this->createLead($salesCustomerId, 'Sales Staff Lead', $salesViewer->id);
        $otherLeadId = $this->createLead($otherCustomerId, 'Other Staff Lead', $otherViewer->id);
        $assignedLeadId = $this->createLead($otherCustomerId, 'Assigned But Not Created', $otherCreator->id, $salesViewer->id);
        $salesPeerLeadId = $this->createLead($salesPeerCustomerId, 'Sales Peer Lead', $salesPeer->id);
        $unattributedLeadId = $this->createLead($uncreatedCustomerId, 'Unattributed Lead');

        $salesFollowupId = $this->createFollowup($salesLeadId, $salesCustomerId, $salesViewer->id);
        $otherFollowupId = $this->createFollowup($otherLeadId, $otherCustomerId, $otherViewer->id);
        $assignedFollowupId = $this->createFollowup($otherLeadId, $otherCustomerId, $otherCreator->id, $salesViewer->id);
        $salesPeerFollowupId = $this->createFollowup($salesPeerLeadId, $salesPeerCustomerId, $salesPeer->id);
        $uncreatedFollowupId = $this->createFollowup(null, $uncreatedCustomerId);

        $this->assertEqualsCanonicalizing(
            [$salesCustomerId, $assignedToSalesId],
            Customer::forUser($salesViewer)->pluck('customer_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$salesLeadId],
            Lead::forUser($salesViewer)->pluck('lead_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$salesFollowupId],
            Followup::forUser($salesViewer)->pluck('followups_id')->all()
        );

        $this->assertEqualsCanonicalizing(
            [$otherCustomerId],
            Customer::forUser($otherViewer)->pluck('customer_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$otherLeadId],
            Lead::forUser($otherViewer)->pluck('lead_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$otherFollowupId],
            Followup::forUser($otherViewer)->pluck('followups_id')->all()
        );

        $this->assertEqualsCanonicalizing(
            [$salesCustomerId, $otherCustomerId, $assignedToSalesId, $assignorOnlyId, $salesPeerCustomerId, $uncreatedCustomerId],
            Customer::forUser($salesCreator)->pluck('customer_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$salesLeadId, $otherLeadId, $assignedLeadId, $salesPeerLeadId, $unattributedLeadId],
            Lead::forUser($salesCreator)->pluck('lead_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$salesFollowupId, $otherFollowupId, $assignedFollowupId, $salesPeerFollowupId, $uncreatedFollowupId],
            Followup::forUser($salesCreator)->pluck('followups_id')->all()
        );
    }

    public function test_call_logs_are_visible_only_to_the_staff_who_logged_them(): void
    {
        $superAdmin = $this->createUser('superadmin@example.test');
        $firstStaff = $this->createUser('first-staff@example.test');
        $secondStaff = $this->createUser('second-staff@example.test');

        $ownCallId = DB::table('call_logs')->insertGetId([
            'user_id' => $firstStaff->id,
            'created_at' => now(),
        ], 'call_id');
        $receivedCallId = DB::table('call_logs')->insertGetId([
            'user_id' => $secondStaff->id,
            'to_user_id' => $firstStaff->id,
            'created_at' => now(),
        ], 'call_id');

        $this->assertSame(
            [$ownCallId],
            CallLog::forUser($firstStaff)->pluck('call_id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$ownCallId, $receivedCallId],
            CallLog::forUser($superAdmin)->pluck('call_id')->all()
        );
        $this->assertCount(0, CallLog::forUser(null)->get());
    }

    private function createUser(string $email): User
    {
        $now = now();
        $id = DB::table('users')->insertGetId([
            'name' => $email,
            'email' => $email,
            'password' => 'password',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::findOrFail($id);
    }

    private function createRole(string $name): int
    {
        $now = now();

        return DB::table('roles')->insertGetId([
            'name' => $name,
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function assignRole(User $user, int $roleId): void
    {
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => User::class,
            'model_id' => $user->id,
        ]);
    }

    private function createCustomer(
        string $name,
        string $mobile,
        ?int $createdBy = null,
        ?int $ownerBy = null,
        ?int $assignBy = null
    ): int
    {
        $now = now();

        return DB::table('customers')->insertGetId([
            'name' => $name,
            'mobile' => $mobile,
            'created_by' => $createdBy,
            'owner_by' => $ownerBy,
            'assign_by' => $assignBy,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'customer_id');
    }

    private function createLead(int $customerId, string $title, ?int $createdBy = null, ?int $assignedTo = null): int
    {
        $now = now();

        return DB::table('leads')->insertGetId([
            'customer_id' => $customerId,
            'lead_title' => $title,
            'created_by' => $createdBy,
            'assigned_to' => $assignedTo,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'lead_id');
    }

    private function createFollowup(?int $leadId, int $customerId, ?int $createdBy = null, ?int $forwardTo = null): int
    {
        $now = now();

        return DB::table('followups')->insertGetId([
            'lead_id' => $leadId,
            'customer_id' => $customerId,
            'created_by' => $createdBy,
            'forward_to' => $forwardTo,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'followups_id');
    }
}
