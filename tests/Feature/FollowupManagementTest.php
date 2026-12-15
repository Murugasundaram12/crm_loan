<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\FollowupApiController;
use App\Http\Controllers\FollowupController;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FollowupManagementTest extends TestCase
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
            $table->boolean('is_on_leave')->default(false);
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
            $table->string('email')->nullable();
            $table->string('customer_type')->nullable();
            $table->unsignedBigInteger('lead_requirement_id')->nullable();
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('owner_by')->nullable();
            $table->unsignedBigInteger('assign_by')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->text('custom_fields')->nullable();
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

        Schema::create('lead_sources', function ($table) {
            $table->id('lead_sources_id');
            $table->string('name');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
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

        Schema::create('lost_reasons', function ($table) {
            $table->id('lost_reason_id');
            $table->string('reason');
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('lead_title');
            $table->unsignedBigInteger('lead_source_id')->nullable();
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('lead_requirement_id')->nullable();
            $table->unsignedBigInteger('lost_reason_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->date('next_followup_date')->nullable();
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

        Schema::create('followup_custom_fields', function ($table) {
            $table->id();
            $table->string('field_label');
            $table->string('field_name');
            $table->string('field_type');
            $table->text('field_options')->nullable();
            $table->string('is_required')->default('No');
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('referral_settings', function ($table) {
            $table->id();
            $table->string('module')->nullable();
            $table->string('field_name')->nullable();
            $table->tinyInteger('is_visible')->default(1);
            $table->tinyInteger('is_required')->default(0);
            $table->timestamps();
        });

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('followup_type')->default('Call');
            $table->string('duration')->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('next_followup_date')->nullable();
            $table->text('custom_fields')->nullable();
            $table->string('followup_status')->default('Pending');
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('followup_reassignments', function ($table) {
            $table->id();
            $table->unsignedBigInteger('followup_id');
            $table->unsignedBigInteger('previous_staff_id');
            $table->unsignedBigInteger('new_staff_id');
            $table->unsignedBigInteger('reassigned_by');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event')->nullable();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('module')->nullable();
            $table->text('description')->nullable();
            $table->longText('old_values')->nullable();
            $table->longText('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();
        });
    }

    public function test_followup_datetime_filtering_completion_history_reassignment_and_reminders(): void
    {
        $branch = Branch::create(['name' => 'Chennai', 'code' => 'CHN']);
        $team1  = Team::create(['branch_id' => $branch->id, 'name' => 'Team 1']);
        $team2  = Team::create(['branch_id' => $branch->id, 'name' => 'Team 2']);

        $manager = User::create(['name' => 'Bank Manager', 'email' => 'bm@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id]);
        $manager->assignRole('Bank Manager');

        $tl1 = User::create(['name' => 'TL 1', 'email' => 'tl1@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team1->id]);
        $tl1->assignRole('Team Leader');

        $tc1 = User::create(['name' => 'TC 1', 'email' => 'tc1@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team1->id]);
        $tc1->assignRole('Telecaller');

        $tc1Peer = User::create(['name' => 'TC 1 Peer', 'email' => 'tc1p@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team1->id]);
        $tc1Peer->assignRole('Telecaller');

        $tc2 = User::create(['name' => 'TC 2', 'email' => 'tc2@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team2->id]);
        $tc2->assignRole('Telecaller');

        $cust = Customer::create(['name' => 'Ravi', 'mobile' => '9876543210', 'branch_id' => $branch->id, 'team_id' => $team1->id, 'created_by' => $tc1->id]);
        $lead = Lead::create(['customer_id' => $cust->customer_id, 'branch_id' => $branch->id, 'team_id' => $team1->id, 'lead_title' => '4W Loan', 'assigned_to' => $tc1->id, 'created_by' => $tc1->id]);

        $todayStr    = Carbon::today()->toDateString();
        $tomorrowStr = Carbon::tomorrow()->toDateString();
        $yesterdayStr = Carbon::yesterday()->toDateString();

        // Create followups with exact datetime
        $fuTodayPending = Followup::create([
            'customer_id' => $cust->customer_id, 'lead_id' => $lead->lead_id,
            'followup_type' => 'Call', 'duration' => '03:00',
            'remarks' => 'Call today at 14:30',
            'next_followup_date' => $todayStr . ' 14:30:00',
            'followup_status' => 'Pending', 'forward_to' => $tc1->id, 'created_by' => $tc1->id,
        ]);
        $fuTodayCompleted = Followup::create([
            'customer_id' => $cust->customer_id, 'lead_id' => $lead->lead_id,
            'followup_type' => 'Call', 'duration' => '02:00',
            'remarks' => 'Completed today',
            'next_followup_date' => $todayStr . ' 10:00:00',
            'followup_status' => 'Completed', 'forward_to' => $tc1->id, 'created_by' => $tc1->id,
        ]);
        $fuOverdue = Followup::create([
            'customer_id' => $cust->customer_id, 'lead_id' => $lead->lead_id,
            'followup_type' => 'Call', 'duration' => '01:00',
            'remarks' => 'Overdue call',
            'next_followup_date' => $yesterdayStr . ' 11:00:00',
            'followup_status' => 'Pending', 'forward_to' => $tc1->id, 'created_by' => $tc1->id,
        ]);
        $fuOtherTeam = Followup::create([
            'customer_id' => $cust->customer_id, 'lead_id' => $lead->lead_id,
            'followup_type' => 'Call', 'duration' => '01:00',
            'remarks' => 'Team 2 call',
            'next_followup_date' => $todayStr . ' 16:00:00',
            'followup_status' => 'Pending', 'forward_to' => $tc2->id, 'created_by' => $tc2->id,
        ]);

        // 1. Datetime cast & Today/Overdue Pending-only filtering (Web)
        $this->assertSame('14:30:00', $fuTodayPending->fresh()->next_followup_date->format('H:i:s'));

        $this->actingAs($tc1);
        $webCtrl = new FollowupController();
        $todayRes = json_decode($webCtrl->listData(new Request(['filter_type' => 'today']))->getContent(), true);
        $this->assertCount(1, $todayRes['data']); // Only Pending today, NOT Completed today
        $this->assertSame($fuTodayPending->followups_id, $todayRes['data'][0]['followups_id']);
        $this->assertSame(1, $todayRes['counts']['today']);
        $this->assertSame(1, $todayRes['counts']['overdue']);

        // 2. Complete & Schedule Next Follow-up + Idempotency on retry
        $nextDt = $tomorrowStr . ' 11:15:00';
        $completeReq = Request::create('/admin/followups/change-status/' . $fuTodayPending->followups_id, 'POST', [
            'followup_status'    => 'Completed',
            'next_followup_date' => $nextDt,
            'next_remarks'       => 'Tomorrow call me at 11:15 AM',
        ]);
        $completeRes = json_decode($webCtrl->changeStatus($completeReq, $fuTodayPending->followups_id)->getContent(), true);
        $this->assertTrue($completeRes['status']);
        $this->assertSame('Completed', $fuTodayPending->fresh()->followup_status);
        $this->assertNotEmpty($completeRes['next_followup']);
        $this->assertSame('Pending', $completeRes['next_followup']['followup_status']);
        $this->assertSame($tomorrowStr, $lead->fresh()->next_followup_date);

        // Retry same request -> should NOT create duplicate Pending follow-up
        $countBeforeRetry = Followup::count();
        $webCtrl->changeStatus($completeReq, $fuTodayPending->followups_id);
        $this->assertSame($countBeforeRetry, Followup::count());

        // 3. History endpoint (scoped)
        $histRes = json_decode($webCtrl->history(new Request(['lead_id' => $lead->lead_id]))->getContent(), true);
        $this->assertTrue($histRes['status']);
        $histIds = array_column($histRes['data'], 'followups_id');
        $this->assertContains($fuTodayPending->followups_id, $histIds);
        $this->assertNotContains($fuOtherTeam->followups_id, $histIds);

        // 4. Reminders (backward compatible + overdue_count/overdue_data)
        $remRes = json_decode($webCtrl->getTodayReminders(new Request())->getContent(), true);
        $this->assertArrayHasKey('count', $remRes);
        $this->assertArrayHasKey('data', $remRes);
        $this->assertSame(1, $remRes['overdue_count']);
        $this->assertCount(1, $remRes['overdue_data']);

        // 5. Reassignment scoping: Telecaller rejected (403), Team Leader team-only (403 outside team, 200 inside team), Bank Manager unrestricted
        $teleReassign = $webCtrl->reassign(Request::create('/admin/followups/reassign/' . $fuOverdue->followups_id, 'POST', ['new_staff_id' => $tc1Peer->id]), $fuOverdue->followups_id);
        $this->assertSame(403, $teleReassign->getStatusCode());

        $this->actingAs($tl1);
        $tlOut = $webCtrl->reassign(Request::create('/admin/followups/reassign/' . $fuOverdue->followups_id, 'POST', ['new_staff_id' => $tc2->id]), $fuOverdue->followups_id);
        $this->assertSame(403, $tlOut->getStatusCode());
        $tlIn = $webCtrl->reassign(Request::create('/admin/followups/reassign/' . $fuOverdue->followups_id, 'POST', ['new_staff_id' => $tc1Peer->id]), $fuOverdue->followups_id);
        $this->assertSame(200, $tlIn->getStatusCode());

        $this->actingAs($manager);
        $bmReassign = $webCtrl->reassign(Request::create('/admin/followups/reassign/' . $fuOtherTeam->followups_id, 'POST', ['new_staff_id' => $tc1->id]), $fuOtherTeam->followups_id);
        $this->assertSame(200, $bmReassign->getStatusCode());

        // 6. Mobile API compatibility & scoping
        $api = new FollowupApiController();
        $apiIdxReq = Request::create('/api/v1/followups', 'GET', ['filter_type' => 'upcoming']);
        $apiIdxReq->setUserResolver(fn () => $tc1);
        $apiIdx = json_decode($api->index($apiIdxReq)->getContent(), true);
        $this->assertTrue($apiIdx['status']);
        $this->assertSame(1, $apiIdx['counts']['upcoming']);

        $apiRemReq = Request::create('/api/v1/followups/today-reminders', 'GET');
        $apiRemReq->setUserResolver(fn () => $tc1);
        $apiRem = json_decode($api->getTodayReminders($apiRemReq)->getContent(), true);
        $this->assertTrue($apiRem['status']);
        $this->assertArrayHasKey('overdue_count', $apiRem);
    }
}
