<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CheckInEnforcementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');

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

        Schema::create('permission_requests', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->string('status')->default('Pending');
            $table->timestamps();
            $table->softDeletes();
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
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);
    }

    public function test_staff_must_check_in_today_before_accessing_web_or_api_modules(): void
    {
        // Reserve ID 1 for Super Admin
        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $telecaller = User::create([
            'name' => 'Telecaller',
            'email' => 'tc.checkin@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);
        $telecaller->assignRole(Role::where('name', 'Telecaller')->where('guard_name', 'web')->firstOrFail());

        // Without check-in: API blocked with 403 + requires_checkin=true
        $this->actingAs($telecaller, 'sanctum')
            ->withHeader('X-Enforce-CheckIn', '1')
            ->getJson('/api/v1/leads')
            ->assertStatus(403)
            ->assertJsonPath('requires_checkin', true);

        // Without check-in: Web redirected to dashboard with warning
        $this->actingAs($telecaller, 'web')
            ->withHeader('X-Enforce-CheckIn', '1')
            ->get('/admin/leads')
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('warning');

        // Without check-in: Attendance & Me remain accessible
        $this->actingAs($telecaller, 'sanctum')
            ->withHeader('X-Enforce-CheckIn', '1')
            ->getJson('/api/v1/attendance/today')
            ->assertStatus(200);

        // After check-in today: API passes middleware
        Attendance::create([
            'user_id' => $telecaller->id,
            'date' => Carbon::today()->toDateString(),
            'check_in' => '09:30:00',
            'status' => 'Present',
        ]);

        $this->actingAs($telecaller, 'sanctum')
            ->withHeader('X-Enforce-CheckIn', '1')
            ->getJson('/api/v1/branches')
            ->assertStatus(200);
    }
}
