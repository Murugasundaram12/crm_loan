<?php

namespace Tests\Feature;

use App\Http\Controllers\DailyTargetController;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DailyTargetManagementTest extends TestCase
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
            $table->unsignedInteger('daily_call_target')->default(25);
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

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('module')->nullable();
            $table->string('action')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_daily_target_update_and_achievement_calculation(): void
    {
        $branch = Branch::create(['name' => 'Main Branch', 'code' => 'MAIN']);
        $team   = Team::create(['branch_id' => $branch->id, 'name' => 'Sales Team']);

        $superAdmin = User::create(['name' => 'Super', 'email' => 'sa@bank.test', 'password' => bcrypt('p')]);
        $superAdmin->assignRole('Super Admin');

        $manager = User::create(['name' => 'Bank Manager', 'email' => 'bm@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id]);
        $manager->assignRole('Bank Manager');

        $empA = User::create(['name' => 'Staff A', 'email' => 'a@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team->id, 'daily_call_target' => 20]);
        $empA->assignRole('Telecaller');

        $empB = User::create(['name' => 'Staff B', 'email' => 'b@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team->id, 'daily_call_target' => 30]);
        $empB->assignRole('Telecaller');

        $today = Carbon::today()->toDateString();

        // Staff A: 10 Answered + 2 Missed (only Answered/Completed count)
        for ($i = 0; $i < 10; $i++) {
            CallLog::create(['user_id' => $empA->id, 'phone' => '90000000' . $i, 'call_status' => 'Answered', 'call_start_time' => $today . ' 10:00:00']);
        }
        CallLog::create(['user_id' => $empA->id, 'phone' => '9000000098', 'call_status' => 'Missed', 'call_start_time' => $today . ' 10:05:00']);
        CallLog::create(['user_id' => $empA->id, 'phone' => '9000000099', 'call_status' => 'No Answer', 'call_start_time' => $today . ' 10:06:00']);

        // Staff B: 15 Completed
        for ($i = 0; $i < 15; $i++) {
            CallLog::create(['user_id' => $empB->id, 'phone' => '80000000' . $i, 'call_status' => 'Completed', 'call_start_time' => $today . ' 11:00:00']);
        }

        // Manager updates Staff A target from 20 to 25
        $this->actingAs($manager);
        $controller = new DailyTargetController();
        $res = $controller->update(new Request(['daily_call_target' => 25]), $empA->id);
        $this->assertSame(302, $res->getStatusCode());
        $this->assertSame(25, $empA->fresh()->daily_call_target);

        $report = $controller->buildTargetReport($manager, new Request(['from_date' => $today, 'to_date' => $today]));
        $rowsById = collect($report['rows'])->keyBy('user_id');

        // Staff A: target 25, completed 10, pending 15, achievement 40%
        $this->assertSame(25, $rowsById[$empA->id]['daily_target']);
        $this->assertSame(10, $rowsById[$empA->id]['completed_calls']);
        $this->assertSame(15, $rowsById[$empA->id]['pending_calls']);
        $this->assertSame(40.0, $rowsById[$empA->id]['achievement']);

        // Staff B: target 30, completed 15, pending 15, achievement 50%
        $this->assertSame(30, $rowsById[$empB->id]['daily_target']);
        $this->assertSame(15, $rowsById[$empB->id]['completed_calls']);
        $this->assertSame(15, $rowsById[$empB->id]['pending_calls']);
        $this->assertSame(50.0, $rowsById[$empB->id]['achievement']);

        // Telecaller cannot update targets
        $this->actingAs($empA);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->update(new Request(['daily_call_target' => 10]), $empB->id);
    }
}
