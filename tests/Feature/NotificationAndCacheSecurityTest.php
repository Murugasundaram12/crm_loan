<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\DemoProcessApiController;
use App\Http\Controllers\DemoProcessController;
use App\Http\Controllers\NotificationController;
use App\Models\DemoProcess;
use App\Models\User;
use App\Notifications\DemoProcessCreated;
use App\Notifications\DemoProcessPending;
use App\Services\FirebaseNotificationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionMethod;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationAndCacheSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('fcmtoken')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $permissionTables = require base_path('database/migrations/2026_05_12_102631_create_permission_tables.php');
        $permissionTables->up();

        $notificationsTable = require base_path('database/migrations/2026_08_27_000001_create_notifications_table.php');
        $notificationsTable->up();

        $this->createUser('Super Admin', 'superadmin@example.test');
    }

    public function test_both_cache_clear_routes_reject_unauthenticated_requests(): void
    {
        foreach ($this->cacheClearUrls() as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
    }

    public function test_cache_clear_routes_require_the_dedicated_permission(): void
    {
        Artisan::shouldReceive('call')->never();
        $staff = $this->createUser('Staff', 'staff@example.test');

        foreach ($this->cacheClearUrls() as $url) {
            $this->actingAs($staff)->getJson($url)->assertForbidden();
        }
    }

    public function test_seeded_admin_permission_can_access_both_cache_clear_routes(): void
    {
        Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        (new PermissionSeeder)->run();

        $admin = $this->createUser('Admin User', 'admin@example.test');
        $admin->assignRole(Role::findByName('Admin', 'web'));

        Artisan::shouldReceive('call')->with('optimize:clear')->twice()->andReturn(0);
        Artisan::shouldReceive('call')->with('permission:cache-reset')->twice()->andReturn(0);

        foreach ($this->cacheClearUrls() as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSeeText('All caches cleared successfully!');
        }
    }

    public function test_staff_can_only_mark_their_own_notifications_as_read(): void
    {
        $owner = $this->createUser('Owner', 'owner@example.test');
        $otherStaff = $this->createUser('Other Staff', 'other@example.test');
        $notificationId = $this->createNotification($owner);
        $controller = app(NotificationController::class);

        $foreignRequest = Request::create('/admin/notifications/mark-as-read/'.$notificationId, 'POST');
        $foreignRequest->setUserResolver(fn () => $otherStaff);
        $foreignResponse = $controller->markAsRead($foreignRequest, $notificationId);

        $this->assertSame(404, $foreignResponse->getStatusCode());
        $this->assertNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));

        $ownerRequest = Request::create('/admin/notifications/mark-as-read/'.$notificationId, 'POST');
        $ownerRequest->setUserResolver(fn () => $owner);
        $ownerResponse = $controller->markAsRead($ownerRequest, $notificationId);

        $this->assertSame(200, $ownerResponse->getStatusCode());
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_super_admin_can_view_and_mark_staff_notifications_as_read(): void
    {
        $superAdmin = User::findOrFail(1);
        $staff = $this->createUser('Staff', 'staff@example.test');
        $notificationId = $this->createNotification($staff);
        $controller = app(NotificationController::class);

        $indexRequest = Request::create('/admin/notifications', 'GET');
        $indexRequest->setUserResolver(fn () => $superAdmin);
        $indexResponse = $controller->index($indexRequest);

        $this->assertSame(200, $indexResponse->getStatusCode());
        $this->assertSame($notificationId, $indexResponse->getData(true)['data'][0]['id']);

        $markRequest = Request::create('/admin/notifications/mark-as-read/'.$notificationId, 'POST');
        $markRequest->setUserResolver(fn () => $superAdmin);
        $markResponse = $controller->markAsRead($markRequest, $notificationId);

        $this->assertSame(200, $markResponse->getStatusCode());
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_demo_creation_sends_one_database_notification_per_recipient_and_survives_fcm_failure(): void
    {
        $recipient = User::findOrFail(1);
        DB::table('users')->where('id', $recipient->id)->update(['fcmtoken' => 'test-device-token']);
        $recipient->refresh();
        $demoProcess = new DemoProcess;
        $demoProcess->forceFill([
            'demo_process_id' => 99,
            'created_by' => $recipient->id,
            'assigned_by' => null,
            'sub_assigned_by' => null,
            'status' => 'Pending',
            'customer_name' => 'Test Customer',
            'customer_phone' => '9000000000',
        ]);
        $demoProcess->setRelation('leadRequirement', null);
        $demoProcess->setRelation('leadSource', null);
        $demoProcess->setRelation('creator', null);

        $firebase = \Mockery::mock(FirebaseNotificationService::class);
        $firebase->shouldReceive('sendNotification')
            ->once()
            ->andThrow(new \RuntimeException('Firebase unavailable'));
        app()->instance(FirebaseNotificationService::class, $firebase);

        foreach ([DemoProcessController::class, DemoProcessApiController::class] as $controllerClass) {
            Notification::fake();
            $controller = app($controllerClass);
            $method = new ReflectionMethod($controllerClass, 'sendDemoNotifications');
            $method->invoke($controller, $demoProcess, 'created');

            Notification::assertSentTo($recipient, DemoProcessCreated::class);
            Notification::assertNotSentTo($recipient, DemoProcessPending::class);
        }
    }

    private function cacheClearUrls(): array
    {
        return [
            '/server-commands/clear-cache',
            '/admin/server-commands/clear-cache',
        ];
    }

    private function createUser(string $name, string $email): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'password' => 'test-password',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function createNotification(User $user): string
    {
        $id = (string) Str::uuid();
        $now = now();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => DemoProcessCreated::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode(['title' => 'Test', 'message' => 'Test notification']),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $id;
    }
}
