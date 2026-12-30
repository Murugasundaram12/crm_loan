<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\CallLogApiController;
use App\Http\Controllers\Api\CallRecordingApiController;
use App\Http\Controllers\Api\LeadDocumentApiController;
use App\Models\Branch;
use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MobileApiIntegrationTest extends TestCase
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
            $table->string('mobile_number')->nullable();
            $table->boolean('is_on_leave')->default(false);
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

        Schema::create('customers', function ($table) {
            $table->id('customer_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('name');
            $table->string('mobile')->nullable();
            $table->string('alternate_mobile')->nullable();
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

        Schema::create('lead_stages', function ($table) {
            $table->id('lead_stage_id');
            $table->string('name');
            $table->integer('sort_order')->default(0);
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
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->tinyInteger('status')->default(1);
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

        Schema::create('lead_documents', function ($table) {
            $table->id('lead_documents_id');
            $table->unsignedBigInteger('lead_id');
            $table->string('document_type');
            $table->string('file_name');
            $table->string('file_path');
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('followups', function ($table) {
            $table->id('followups_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->string('followup_type')->default('Call');
            $table->string('duration')->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('next_followup_date')->nullable();
            $table->string('followup_status')->default('Pending');
            $table->unsignedBigInteger('forward_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_recordings', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('recording_file')->nullable();
            $table->string('duration')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('to_user_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('customer_code')->nullable();
            $table->string('customer_name')->nullable();
            $table->unsignedBigInteger('followup_id')->nullable();
            $table->string('followup_code')->nullable();
            $table->date('followup_date')->nullable();
            $table->string('phone')->nullable();
            $table->string('call_type')->nullable();
            $table->string('call_category')->nullable();
            $table->string('call_source')->nullable();
            $table->string('duration')->nullable();
            $table->dateTime('call_start_time')->nullable();
            $table->dateTime('call_end_time')->nullable();
            $table->string('call_status')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recording_id')->nullable();
            $table->string('recording_file')->nullable();
            $table->timestamp('created_at')->nullable();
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

    public function test_daily_target_api_recording_security_idempotency_and_documents(): void
    {
        $branch = Branch::create(['name' => 'Chennai', 'code' => 'CHN']);
        $team1  = Team::create(['branch_id' => $branch->id, 'name' => 'Team 1']);
        $team2  = Team::create(['branch_id' => $branch->id, 'name' => 'Team 2']);

        $manager = User::create(['name' => 'Bank Manager', 'email' => 'bm@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'daily_call_target' => 25]);
        $manager->assignRole('Bank Manager');

        $tc1 = User::create(['name' => 'TC 1', 'email' => 'tc1@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team1->id, 'daily_call_target' => 20]);
        $tc1->assignRole('Telecaller');

        $tc2 = User::create(['name' => 'TC 2', 'email' => 'tc2@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team2->id, 'daily_call_target' => 30]);
        $tc2->assignRole('Telecaller');

        $hr = User::create(['name' => 'HR', 'email' => 'hr@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id]);
        $hr->assignRole('HR');

        $cust = Customer::create(['name' => 'Arun', 'mobile' => '9876543210', 'branch_id' => $branch->id, 'team_id' => $team1->id, 'created_by' => $tc1->id]);
        $lead1 = Lead::create(['customer_id' => $cust->customer_id, 'branch_id' => $branch->id, 'team_id' => $team1->id, 'lead_title' => '4W Loan', 'assigned_to' => $tc1->id, 'created_by' => $tc1->id]);
        $lead2 = Lead::create(['customer_id' => $cust->customer_id, 'branch_id' => $branch->id, 'team_id' => $team2->id, 'lead_title' => 'Other Lead', 'assigned_to' => $tc2->id, 'created_by' => $tc2->id]);

        $callCtrl = new CallLogApiController();
        $today = Carbon::today()->toDateString();

        // 1. Valid audio upload + idempotency key
        $audioFile = UploadedFile::fake()->create('call1.mp3', 200, 'audio/mpeg');
        $storeReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number'    => '9876543210',
            'lead_id'         => $lead1->lead_id,
            'call_status'     => 'Answered',
            'call_duration'   => '02:30',
            'call_start_time' => $today . ' 10:00:00',
            'idempotency_key' => 'mob-call-001',
        ], [], ['recording_file' => $audioFile]);
        $storeReq->setUserResolver(fn () => $tc1);

        $storeRes = $callCtrl->store($storeReq);
        $this->assertSame(201, $storeRes->getStatusCode(), $storeRes->getContent());
        $this->assertSame(1, CallLog::count());
        $this->assertSame(1, CallRecording::count());

        // 2. Duplicate upload retry with same idempotency_key -> prevented
        $retryReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number'    => '9876543210',
            'lead_id'         => $lead1->lead_id,
            'call_status'     => 'Answered',
            'idempotency_key' => 'mob-call-001',
        ]);
        $retryReq->setUserResolver(fn () => $tc1);
        $retryRes = $callCtrl->store($retryReq);
        $this->assertSame(200, $retryRes->getStatusCode());
        $retryData = json_decode($retryRes->getContent(), true);
        $this->assertTrue($retryData['duplicate_prevented']);
        $this->assertSame(1, CallLog::count());
        $this->assertSame(1, CallRecording::count());

        // 3. Invalid MIME rejection
        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
        $badMimeReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number' => '9876543210',
        ], [], ['recording_file' => $badFile]);
        $badMimeReq->setUserResolver(fn () => $tc1);
        $this->assertSame(422, $callCtrl->store($badMimeReq)->getStatusCode());

        // 4. Oversized upload (> 20MB) rejection
        $hugeFile = UploadedFile::fake()->create('huge.mp3', 21000, 'audio/mpeg');
        $hugeReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number' => '9876543210',
        ], [], ['recording_file' => $hugeFile]);
        $hugeReq->setUserResolver(fn () => $tc1);
        $this->assertSame(422, $callCtrl->store($hugeReq)->getStatusCode());

        // 5. Legacy string-path compatibility + traversal rejection
        $legacyReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number'   => '9876543211',
            'call_status'    => 'Answered',
            'call_start_time'=> $today . ' 10:15:00',
            'recording_file' => 'uploads/call_recordings/legacy_mobile.mp3',
        ]);
        $legacyReq->setUserResolver(fn () => $tc1);
        $this->assertSame(201, $callCtrl->store($legacyReq)->getStatusCode());

        $traversalReq = Request::create('/api/v1/call-logs', 'POST', [
            'phone_number'   => '9876543212',
            'call_status'    => 'Missed',
            'recording_file' => '../../.env',
        ]);
        $traversalReq->setUserResolver(fn () => $tc1);
        $travRes = json_decode($callCtrl->store($traversalReq)->getContent(), true);
        $this->assertNull($travRes['data']['recording_path']);

        // 6. Daily Call Target API (totalCallsSummary)
        $sumReq = Request::create('/api/v1/calls/summary', 'GET', ['period' => 'day', 'date' => $today]);
        $sumReq->setUserResolver(fn () => $tc1);
        $sumData = json_decode($callCtrl->totalCallsSummary($sumReq)->getContent(), true)['data'];

        $this->assertSame(20, $sumData['daily_target']);
        $this->assertSame(2, $sumData['completed_calls']);
        $this->assertSame(18, $sumData['pending_calls']);
        $this->assertEquals(10.0, $sumData['target_achievement_percentage']);
        $this->assertArrayHasKey('total_calls', $sumData);
        $this->assertArrayHasKey('answered_calls', $sumData);

        // 7. Call Recording List & Playback Authorization
        $recCtrl = new CallRecordingApiController();
        $recId = CallRecording::first()->call_id;

        $tc1ListReq = Request::create('/api/v1/call-recordings', 'GET');
        $tc1ListReq->setUserResolver(fn () => $tc1);
        $this->assertSame(200, $recCtrl->index($tc1ListReq)->getStatusCode());

        $tc1PlayReq = Request::create('/api/v1/call-recordings/' . $recId . '/play', 'GET');
        $tc1PlayReq->setUserResolver(fn () => $tc1);
        $this->assertSame(200, $recCtrl->play($tc1PlayReq, $recId)->getStatusCode());

        $tc2PlayReq = Request::create('/api/v1/call-recordings/' . $recId . '/play', 'GET');
        $tc2PlayReq->setUserResolver(fn () => $tc2);
        $this->assertSame(404, $recCtrl->play($tc2PlayReq, $recId)->getStatusCode());

        $hrListReq = Request::create('/api/v1/call-recordings', 'GET');
        $hrListReq->setUserResolver(fn () => $hr);
        $this->assertSame(403, $recCtrl->index($hrListReq)->getStatusCode());

        $bmPlayReq = Request::create('/api/v1/call-recordings/' . $recId . '/play', 'GET');
        $bmPlayReq->setUserResolver(fn () => $manager);
        $this->assertSame(200, $recCtrl->play($bmPlayReq, $recId)->getStatusCode());

        // Web CallRecordingController@play authorization check
        $webRecCtrl = new \App\Http\Controllers\CallRecordingController();
        $this->actingAs($tc1);
        $this->assertSame(200, $webRecCtrl->play($recId)->getStatusCode());
        $this->actingAs($manager);
        $this->assertSame(200, $webRecCtrl->play($recId)->getStatusCode());
        $this->actingAs($tc2);
        $threw404 = false;
        try {
            $webRecCtrl->play($recId);
        } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
            $threw404 = true;
        }
        $this->assertTrue($threw404);

        // 8. Lead Document API upload & authorization
        $docCtrl = new LeadDocumentApiController();
        $pdfFile = UploadedFile::fake()->create('aadhaar.pdf', 150, 'application/pdf');
        $docStoreReq = Request::create('/api/v1/lead-documents', 'POST', [
            'lead_id'       => $lead1->lead_id,
            'document_type' => 'Aadhaar',
        ], [], ['document_file' => $pdfFile]);
        $docStoreReq->setUserResolver(fn () => $tc1);
        $this->assertSame(201, $docCtrl->store($docStoreReq)->getStatusCode());

        // TC1 cannot upload to TC2's lead -> 403
        $unauthDocReq = Request::create('/api/v1/lead-documents', 'POST', [
            'lead_id'       => $lead2->lead_id,
            'document_type' => 'PAN',
        ], [], ['document_file' => UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf')]);
        $unauthDocReq->setUserResolver(fn () => $tc1);
        $this->assertSame(403, $docCtrl->store($unauthDocReq)->getStatusCode());

        // 9. Existing checkout/logout business rule verification (logout unrestricted for all roles)
        $this->assertTrue($tc1->canCheckOut()['allowed']);
        $this->assertTrue($tc1->canLogout()['allowed']);
        $this->assertSame(0, $tc1->canLogout()['required']);

        // Clean up uploaded fake files
        foreach (CallRecording::all() as $rec) {
            if ($rec->recording_file && file_exists(public_path($rec->recording_file))) {
                @unlink(public_path($rec->recording_file));
            }
        }
        foreach (LeadDocument::all() as $doc) {
            if ($doc->file_path && file_exists(public_path($doc->file_path))) {
                @unlink(public_path($doc->file_path));
            }
        }
    }
}
