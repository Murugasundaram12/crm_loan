<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Role;
use App\Models\SalaryAdjustment;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HrManagementSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');

        $this->createMinimalSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);

        // Reserve ID 1 so test users do not match User::isAdmin() ($this->id === 1)
        $this->createUserWithRole('Super Admin', 'system.admin@example.com');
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
            $table->decimal('base_salary', 10, 2)->default(15000);
            $table->string('date_of_joining')->nullable();
            $table->string('check_in_time')->nullable();
            $table->string('check_out_time')->nullable();
            $table->string('allow_check_in_time')->nullable();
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

        Schema::create('attendance', function ($table) {
            $table->id('attendance_id');
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->string('check_in')->nullable();
            $table->string('check_out')->nullable();
            $table->string('permission_start')->nullable();
            $table->string('permission_end')->nullable();
            $table->string('second_check_in')->nullable();
            $table->string('second_check_out')->nullable();
            $table->text('sessions')->nullable();
            $table->decimal('working_hours', 5, 2)->nullable();
            $table->string('status')->default('Present');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leave_requests', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('leave_type')->nullable();
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->decimal('days', 5, 2)->default(1);
            $table->string('status')->default('Pending');
            $table->string('final_status')->default('Pending');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leaves', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('leave_type')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('days', 5, 2)->default(1);
            $table->string('status')->default('Pending');
            $table->string('final_status')->default('Pending');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('incentives', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->date('incentive_date')->nullable();
            $table->string('status')->default('Approved');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('salary_adjustments', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('month');
            $table->decimal('ot_income', 10, 2)->nullable();
            $table->decimal('leave_deduction', 10, 2)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('action')->nullable();
            $table->string('module')->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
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
            'base_salary' => 15000,
        ], $attributes));

        $role = Role::where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
        $user->assignRole($role);

        return $user;
    }

    public function test_telecaller_cannot_edit_or_reset_salary_adjustments(): void
    {
        $telecaller = $this->createUserWithRole('Telecaller', 'telecaller1@example.com');
        $otherStaff = $this->createUserWithRole('Telecaller', 'telecaller2@example.com');

        $this->actingAs($telecaller, 'web')
            ->postJson('/admin/leaves/salary-report/update-adjustment', [
                'user_id' => $otherStaff->id,
                'month' => '2026-12',
                'field' => 'ot_income',
                'value' => 500,
            ])
            ->assertStatus(403);

        $this->actingAs($telecaller, 'web')
            ->postJson('/admin/leaves/salary-report/reset-adjustment', [
                'user_id' => $otherStaff->id,
                'month' => '2026-12',
                'field' => 'all',
            ])
            ->assertStatus(403);
    }

    public function test_telecaller_cannot_access_other_staff_salary_via_api_but_can_view_own(): void
    {
        $telecaller = $this->createUserWithRole('Telecaller', 'telecaller.api@example.com');
        $otherStaff = $this->createUserWithRole('Telecaller', 'other.api@example.com');
        $teamLeader = $this->createUserWithRole('Team Leader', 'tl.api@example.com');

        $this->actingAs($telecaller, 'sanctum')
            ->getJson('/api/v1/salary/next-details')
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->actingAs($telecaller, 'sanctum')
            ->getJson('/api/v1/salary/next-details?staff_id=' . $otherStaff->id)
            ->assertStatus(403);

        $this->actingAs($telecaller, 'sanctum')
            ->getJson('/api/v1/salary/list?staff_id=' . $otherStaff->id)
            ->assertStatus(403);

        $this->actingAs($teamLeader, 'sanctum')
            ->getJson('/api/v1/salary/next-details')
            ->assertStatus(403);
    }

    public function test_hr_and_bank_manager_can_access_permitted_salary_functions(): void
    {
        $hr = $this->createUserWithRole('HR', 'hr.salary@example.com');
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.salary@example.com');
        $staff = $this->createUserWithRole('Telecaller', 'staff.salary@example.com');

        $this->actingAs($hr, 'web')
            ->postJson('/admin/leaves/salary-report/update-adjustment', [
                'user_id' => $staff->id,
                'month' => '2026-12',
                'field' => 'ot_income',
                'value' => 1200,
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->actingAs($bankManager, 'sanctum')
            ->getJson('/api/v1/salary/next-details?staff_id=' . $staff->id)
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->actingAs($hr, 'sanctum')
            ->getJson('/api/v1/salary/next-details?staff_id=' . $staff->id)
            ->assertStatus(200)
            ->assertJsonPath('status', true);
    }

    public function test_hr_and_bank_manager_can_create_manual_attendance_and_duplicates_are_rejected(): void
    {
        $hr = $this->createUserWithRole('HR', 'hr.att@example.com');
        $bankManager = $this->createUserWithRole('Bank Manager', 'bm.att@example.com');
        $staffA = $this->createUserWithRole('Telecaller', 'staffa.att@example.com');
        $staffB = $this->createUserWithRole('Telecaller', 'staffb.att@example.com');

        $this->flushSession();
        $this->actingAs($hr, 'web')
            ->postJson('/admin/attendance/store', [
                'user_id' => $staffA->id,
                'date' => '2026-12-16',
                'check_in' => '09:30:00',
                'status' => 'Present',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->flushSession();
        $this->actingAs($bankManager, 'web')
            ->postJson('/admin/attendance/store', [
                'user_id' => $staffB->id,
                'date' => '2026-12-16',
                'check_in' => '09:45:00',
                'status' => 'Present',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $this->flushSession();
        $this->actingAs($hr, 'web')
            ->postJson('/admin/attendance/store', [
                'user_id' => $staffA->id,
                'date' => '2026-12-16',
                'check_in' => '10:00:00',
                'status' => 'Late',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', false);
    }

    public function test_out_of_scope_attendance_cannot_be_edited_updated_or_deleted(): void
    {
        $branch = Branch::create(['name' => 'Main Branch', 'status' => 1]);
        $team1 = Team::create(['name' => 'Team 1', 'branch_id' => $branch->id, 'status' => 1]);
        $team2 = Team::create(['name' => 'Team 2', 'branch_id' => $branch->id, 'status' => 1]);

        $teamLeader = $this->createUserWithRole('Team Leader', 'tl.att@example.com', [
            'branch_id' => $branch->id,
            'team_id' => $team1->id,
        ]);
        $team1->update(['leader_id' => $teamLeader->id]);
        $teamLeader->givePermissionTo(['attendance.edit', 'attendance.delete']);

        $outOfScopeStaff = $this->createUserWithRole('Telecaller', 'other.att@example.com', [
            'branch_id' => $branch->id,
            'team_id' => $team2->id,
        ]);

        $attendance = Attendance::create([
            'user_id' => $outOfScopeStaff->id,
            'date' => '2026-12-16',
            'check_in' => '09:30:00',
            'status' => 'Present',
        ]);

        $this->actingAs($teamLeader, 'web')
            ->getJson('/admin/attendance/edit/' . $attendance->attendance_id)
            ->assertStatus(403);

        $this->actingAs($teamLeader, 'web')
            ->postJson('/admin/attendance/update/' . $attendance->attendance_id, [
                'user_id' => $outOfScopeStaff->id,
                'date' => '2026-12-16',
                'check_in' => '10:00:00',
                'status' => 'Late',
            ])
            ->assertStatus(403);

        $this->actingAs($teamLeader, 'web')
            ->deleteJson('/admin/attendance/delete/' . $attendance->attendance_id)
            ->assertStatus(403);
    }

    public function test_team_leader_cannot_update_out_of_scope_staff(): void
    {
        $branch = Branch::create(['name' => 'Main Branch', 'status' => 1]);
        $team1 = Team::create(['name' => 'Team 1', 'branch_id' => $branch->id, 'status' => 1]);
        $team2 = Team::create(['name' => 'Team 2', 'branch_id' => $branch->id, 'status' => 1]);

        $teamLeader = $this->createUserWithRole('Team Leader', 'tl.staff@example.com', [
            'branch_id' => $branch->id,
            'team_id' => $team1->id,
        ]);
        $team1->update(['leader_id' => $teamLeader->id]);
        $teamLeader->givePermissionTo('staff.edit');

        $outOfScopeStaff = $this->createUserWithRole('Telecaller', 'other.staff@example.com', [
            'branch_id' => $branch->id,
            'team_id' => $team2->id,
        ]);

        $this->actingAs($teamLeader, 'web')
            ->get('/admin/edit_staff/' . $outOfScopeStaff->id)
            ->assertStatus(403);

        $this->actingAs($teamLeader, 'web')
            ->post('/admin/edit_staff/' . $outOfScopeStaff->id, [
                'name' => 'Hacked Name',
                'email' => $outOfScopeStaff->email,
            ])
            ->assertStatus(403);
    }
}
