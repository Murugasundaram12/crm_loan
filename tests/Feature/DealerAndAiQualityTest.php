<?php

namespace Tests\Feature;

use App\Models\CallQualityAnalysis;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\GeneralSetting;
use App\Models\Lead;
use App\Models\User;
use App\Services\AiCallAnalysisService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DealerAndAiQualityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('app.url', 'http://localhost');
        URL::forceRootUrl('http://localhost');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->createSchema();
    }

    private function createSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedInteger('daily_call_target')->default(25);
            $table->tinyInteger('status')->default(1);
            $table->boolean('is_on_leave')->default(false);
            $table->rememberToken();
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

        Schema::create('model_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });

        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::create('role_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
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
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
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

        Schema::create('team_user', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('team_id');
            $table->string('role_in_team')->default('member');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('dealers', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('owner_name')->nullable();
            $table->string('mobile', 25)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('city', 120)->nullable();
            $table->text('address')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('dealer_type', 30)->default('dealer');
            $table->unsignedInteger('monthly_case_target')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customers', function ($table) {
            $table->id('customer_id');
            $table->string('customer_type')->default('user');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('name');
            $table->string('mobile', 20)->unique();
            $table->string('email')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branch_customer', function ($table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_team', function ($table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('team_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_type')->default('user');
            $table->string('mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('lead_title');
            $table->unsignedBigInteger('lead_source_id')->nullable();
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('lead_requirement_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('priority')->default('medium');
            $table->decimal('expected_amount', 12, 2)->nullable();
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->decimal('debited_amount', 12, 2)->nullable();
            $table->string('finance_bank_name', 150)->nullable();
            $table->decimal('login_amount', 12, 2)->nullable();
            $table->date('login_date')->nullable();
            $table->date('approved_date')->nullable();
            $table->date('dispatched_date')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_number')->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->text('description')->nullable();
            $table->text('custom_fields')->nullable();
            $table->date('next_followup_date')->nullable();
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

        Schema::create('lead_custom_fields', function ($table) {
            $table->id();
            $table->string('field_label');
            $table->string('field_name');
            $table->string('field_type')->default('text');
            $table->text('field_options')->nullable();
            $table->string('is_required')->default('No');
            $table->tinyInteger('status')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('referral_settings', function ($table) {
            $table->id();
            $table->integer('referral_points')->default(100);
            $table->text('form_fields_config')->nullable();
            $table->timestamps();
        });

        Schema::create('call_recordings', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('recording_file');
            $table->string('duration')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_quality_analyses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('call_recording_id')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('status', 30)->default('pending');
            $table->boolean('is_quality_call')->default(false);
            $table->string('quality_tier', 20)->nullable();
            $table->unsignedTinyInteger('quality_score')->nullable();
            $table->longText('transcript')->nullable();
            $table->text('ai_summary')->nullable();
            $table->text('recommended_action')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('general_settings', function ($table) {
            $table->id();
            $table->string('company_name')->default('Loan CRM');
            $table->string('theme_color')->default('#df6b0c');
            $table->tinyInteger('salary')->default(0);
            $table->boolean('sms_auto_missed_call')->default(false);
            $table->boolean('ai_quality_enabled')->default(false);
            $table->text('openai_api_key')->nullable();
            $table->string('openai_model', 80)->default('gpt-4o-mini');
            $table->unsignedInteger('ai_min_call_duration')->default(15);
            $table->text('ai_quality_prompt')->nullable();
            $table->string('ai_daily_report_time', 10)->default('18:30');
            $table->timestamps();
        });

        Schema::create('audit_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('module');
            $table->text('description')->nullable();
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();
        });
    }

    public function test_dealers_lead_pipeline_and_ai_quality_filtration_end_to_end(): void
    {
        $role = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        foreach (['customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'leads.view', 'leads.create', 'leads.edit', 'call-recordings.view'] as $perm) {
            Permission::create(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($perm);
        }

        $admin = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.local',
            'password' => Hash::make('secret123'),
            'status'   => 1,
        ]);
        $admin->assignRole($role);

        // 1. Create Dealer + Toggle Prime Dealer + Bulk CSV Import
        $this->actingAs($admin)
            ->postJson('/admin/dealers/store', [
                'name'        => 'Abhi Cars',
                'owner_name'  => 'Abhi',
                'mobile'      => '9840011223',
                'city'        => 'Chennai',
                'dealer_type' => 'dealer',
                'status'      => '1',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        $dealer = Dealer::where('name', 'Abhi Cars')->firstOrFail();

        $this->actingAs($admin)
            ->postJson("/admin/dealers/toggle-prime/{$dealer->id}")
            ->assertStatus(200)
            ->assertJson(['dealer_type' => 'prime_dealer']);

        $csvContent = "name,owner_name,mobile,city,dealer_type\nHareesh Cars,Hareesh,9840099887,Coimbatore,prime_dealer\n";
        $csvFile = UploadedFile::fake()->createWithContent('dealers.csv', $csvContent);

        $this->actingAs($admin)
            ->postJson('/admin/dealers/import', ['file' => $csvFile])
            ->assertStatus(200)
            ->assertJson(['status' => true, 'inserted' => 1]);

        // Re-importing same CSV must skip duplicates
        $csvFileDup = UploadedFile::fake()->createWithContent('dealers_dup.csv', $csvContent);
        $this->actingAs($admin)
            ->postJson('/admin/dealers/import', ['file' => $csvFileDup])
            ->assertStatus(200)
            ->assertJson(['status' => true, 'inserted' => 0, 'duplicates' => 1]);

        $this->actingAs($admin)
            ->getJson('/admin/dealers/search?q=Abhi')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $dealer->id);

        // 2. Create Lead linked to Dealer + Pipeline Fields
        $this->actingAs($admin)
            ->postJson('/admin/leads/store', [
                'customer_name'     => 'Murugasundaram',
                'customer_type'     => 'user',
                'mobile'            => '9840055566',
                'lead_title'        => 'Swift Used Car Loan',
                'dealer_id'         => $dealer->id,
                'priority'          => 'high',
                'expected_amount'   => 500000,
                'finance_bank_name' => 'TVS Finance',
                'login_amount'      => 500000,
                'login_date'        => date('Y-m-d'),
                'status'            => '1',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('leads', [
            'lead_title'        => 'Swift Used Car Loan',
            'dealer_id'         => $dealer->id,
            'finance_bank_name' => 'TVS Finance',
        ]);

        // 3. AI Call Quality Filtration (Skip short call + Analyze quality call via mocked OpenAI)
        GeneralSetting::create([
            'company_name'         => 'Loan CRM',
            'ai_quality_enabled'   => true,
            'openai_api_key'       => 'sk-test-fake-key',
            'openai_model'         => 'gpt-4o-mini',
            'ai_min_call_duration' => 15,
        ]);

        $tmpRel = 'uploads/call_recordings/test_ai_sample.mp3';
        $tmpFull = public_path($tmpRel);
        if (!is_dir(dirname($tmpFull))) {
            mkdir(dirname($tmpFull), 0777, true);
        }
        file_put_contents($tmpFull, 'FAKE_MP3_CONTENT');

        try {
            $shortRec = CallRecording::create([
                'recording_file' => $tmpRel,
                'duration'       => '00:08',
                'created_by'     => $admin->id,
            ]);

            $lead = Lead::firstOrFail();
            $goodRec = CallRecording::create([
                'lead_id'        => $lead->lead_id,
                'customer_id'    => $lead->customer_id,
                'recording_file' => $tmpRel,
                'duration'       => '01:15',
                'created_by'     => $admin->id,
            ]);

            Http::fake([
                'api.openai.com/v1/audio/transcriptions' => Http::response([
                    'text' => 'Sir used car loan interest rate evlo? Naan Aadhaar PAN documents naalaikku anuppuren.',
                ], 200),
                'api.openai.com/v1/chat/completions' => Http::response([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'is_quality_call'    => true,
                                'quality_score'      => 92,
                                'summary'            => 'Customer asked used car loan interest rate and agreed to share Aadhaar/PAN tomorrow.',
                                'recommended_action' => 'Collect Aadhaar & PAN and share TVS Finance interest quote.',
                            ]),
                        ],
                    ]],
                ], 200),
            ]);

            $result = app(AiCallAnalysisService::class)->analyzePendingBatch(10);

            $this->assertTrue($result['enabled']);
            $this->assertSame(2, $result['processed']);
            $this->assertSame(1, $result['quality']);
            $this->assertSame(1, $result['skipped']);

            $this->assertDatabaseHas('call_quality_analyses', [
                'call_recording_id' => $shortRec->call_id,
                'status'            => CallQualityAnalysis::STATUS_SKIPPED,
                'is_quality_call'   => 0,
            ]);

            $this->assertDatabaseHas('call_quality_analyses', [
                'call_recording_id' => $goodRec->call_id,
                'status'            => CallQualityAnalysis::STATUS_COMPLETED,
                'is_quality_call'   => 1,
                'quality_score'     => 92,
            ]);

            // 4. AI Quality Report Web + PDF
            $this->actingAs($admin)
                ->get('/admin/ai-quality-reports?date=' . date('Y-m-d'))
                ->assertStatus(200)
                ->assertSee('Collect Aadhaar &amp; PAN', false);

            $pdfResp = $this->actingAs($admin)
                ->get('/admin/ai-quality-reports/pdf?date=' . date('Y-m-d'));
            $pdfResp->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        } finally {
            @unlink($tmpFull);
        }
    }
}
