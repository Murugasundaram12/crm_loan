<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\LeadApiController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadDocumentController;
use App\Models\Branch;
use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadDocument;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\BankLoanCategorySeeder;
use Database\Seeders\BankRolePermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LoanLeadManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->seed(PermissionSeeder::class);
        $this->seed(BankRolePermissionSeeder::class);
        $this->seed(BankLoanCategorySeeder::class);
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

        Schema::create('customers', function ($table) {
            $table->id('customer_id');
            $table->string('customer_type')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('name');
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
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
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_team', function ($table) {
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('team_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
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

        Schema::create('lead_custom_fields', function ($table) {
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

        Schema::create('leads', function ($table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_type')->nullable();
            $table->string('mobile')->nullable();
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
            $table->string('vehicle_model', 150)->nullable();
            $table->string('vehicle_number', 50)->nullable();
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
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('lead_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('lead_team', function ($table) {
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('team_id');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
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

        Schema::create('credit_requests', function ($table) {
            $table->id();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('username')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('credit_amount', 12, 2)->default(0);
            $table->boolean('is_estimate')->default(false);
            $table->string('status')->nullable();
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pending_works', function ($table) {
            $table->id('pending_work_id');
            $table->text('notes')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_recordings', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_logs', function ($table) {
            $table->id('call_id');
            $table->unsignedBigInteger('lead_id')->nullable();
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

    public function test_loan_categories_amounts_vehicle_fields_and_stage_side_effects(): void
    {
        $branch = Branch::create(['name' => 'Chennai', 'code' => 'CHN']);
        $team = Team::create(['branch_id' => $branch->id, 'name' => 'Team 1']);

        $manager = User::create(['name' => 'Bank Manager', 'email' => 'bm@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id]);
        $manager->assignRole('Bank Manager');

        $telecaller = User::create(['name' => 'Telecaller', 'email' => 'tc@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id, 'team_id' => $team->id]);
        $telecaller->assignRole('Telecaller');

        // 1. All 4 vehicle loan categories exist
        foreach (['4-Wheeler Loan', 'Used Vehicle Loan', 'New Vehicle Loan', 'Heavy Vehicle Loan'] as $cat) {
            $this->assertTrue(LeadRequirement::where('name', $cat)->exists(), "Missing category {$cat}");
        }

        // Stages
        $stageSaleClosed = LeadStage::create(['lead_stage_id' => 6, 'name' => 'Sale closed', 'sort_order' => 1, 'status' => 0]);
        $stageWaiting    = LeadStage::create(['lead_stage_id' => 8, 'name' => 'Waiting', 'sort_order' => 2, 'status' => 1]);
        $stageApproved   = LeadStage::create(['lead_stage_id' => 12, 'name' => 'Loan Approved', 'sort_order' => 6, 'status' => 1]);
        $stageDebited    = LeadStage::create(['lead_stage_id' => 13, 'name' => 'Loan Debited', 'sort_order' => 7, 'status' => 1]);

        $newVehCat = LeadRequirement::where('name', 'New Vehicle Loan')->first();

        $this->actingAs($telecaller);
        $webController = new LeadController();

        // 2. Existing CRM lead creation without new fields succeeds
        $res1 = $webController->store(Request::create('/admin/leads/store', 'POST', [
            'customer_name'  => 'Generic Customer',
            'customer_type'  => 'user',
            'mobile'         => '9876543210',
            'lead_title'     => 'Generic Lead',
            'priority'       => 'medium',
            'expected_amount'=> 100000,
            'lead_stage_id'  => $stageWaiting->lead_stage_id,
            'status'         => 1,
        ]));
        $this->assertSame(200, $res1->getStatusCode());
        $this->assertDatabaseHas('leads', ['lead_title' => 'Generic Lead', 'approved_amount' => null]);

        // 3. Bank loan stages (8-13) do NOT trigger CreditRequest
        $this->assertSame(0, CreditRequest::count());

        // 4. Loan lead with amounts & vehicle info + pending_amount calculation
        $res2 = $webController->store(Request::create('/admin/leads/store', 'POST', [
            'customer_name'       => 'Loan Customer',
            'customer_type'       => 'user',
            'mobile'              => '9876543211',
            'lead_title'          => 'New Car Loan',
            'lead_requirement_id' => $newVehCat->lead_requirements_id,
            'lead_stage_id'       => $stageApproved->lead_stage_id,
            'priority'            => 'high',
            'expected_amount'     => 800000,
            'approved_amount'     => 700000,
            'debited_amount'      => 500000,
            'vehicle_model'       => 'Hyundai Creta',
            'vehicle_number'      => 'TN01AB1234',
            'vehicle_year'        => 2025,
            'status'              => 1,
        ]));
        $this->assertSame(200, $res2->getStatusCode());
        $loanLead = Lead::where('lead_title', 'New Car Loan')->first();
        $this->assertNotNull($loanLead);
        $this->assertSame('Hyundai Creta', $loanLead->vehicle_model);
        $this->assertSame('TN01AB1234', $loanLead->vehicle_number);
        $this->assertSame(2025, $loanLead->vehicle_year);
        $this->assertSame(200000.0, $loanLead->pending_amount);
        $this->assertSame(0, CreditRequest::count());

        // 5. Debited > Approved rejected on Web
        $threw = false;
        try {
            $webController->store(Request::create('/admin/leads/store', 'POST', [
                'customer_name'   => 'Bad Amount',
                'customer_type'   => 'user',
                'mobile'          => '9876543212',
                'lead_title'      => 'Invalid Debit Lead',
                'priority'        => 'medium',
                'approved_amount' => 100000,
                'debited_amount'  => 150000,
                'status'          => 1,
            ]));
        } catch (ValidationException $e) {
            $threw = true;
            $this->assertArrayHasKey('debited_amount', $e->errors());
        }
        $this->assertTrue($threw, 'Expected ValidationException when debited_amount > approved_amount');

        // 6. Existing stage-6 (Sale closed) still triggers CreditRequest
        $webController->store(Request::create('/admin/leads/store', 'POST', [
            'customer_name'  => 'Closed Customer',
            'customer_type'  => 'user',
            'mobile'         => '9876543213',
            'lead_title'     => 'Legacy Sale Closed',
            'lead_stage_id'  => $stageSaleClosed->lead_stage_id,
            'priority'       => 'medium',
            'expected_amount'=> 50000,
            'status'         => 1,
        ]));
        $this->assertSame(1, CreditRequest::count());

        // 7. API backward compatibility + new fields + debited > approved rejection
        $api = new LeadApiController();
        $apiReq1 = Request::create('/api/v1/leads', 'POST', [
            'customer_name' => 'API Legacy',
            'customer_type' => 'user',
            'mobile'        => '9876543214',
            'lead_title'    => 'API Legacy Lead',
            'priority'      => 'low',
            'status'        => 1,
        ]);
        $apiReq1->setUserResolver(fn () => $telecaller);
        $apiRes1 = $api->store($apiReq1);
        $this->assertSame(201, $apiRes1->getStatusCode(), $apiRes1->getContent());

        $apiReqBad = Request::create('/api/v1/leads', 'POST', [
            'customer_name'   => 'API Bad',
            'customer_type'   => 'user',
            'mobile'          => '9876543215',
            'lead_title'      => 'API Invalid Debit',
            'priority'        => 'low',
            'approved_amount' => 200000,
            'debited_amount'  => 250000,
            'status'          => 1,
        ]);
        $apiReqBad->setUserResolver(fn () => $telecaller);
        $apiResBad = $api->store($apiReqBad);
        $this->assertSame(422, $apiResBad->getStatusCode());

        // 8. Documents: category-aware checklist + existing & new bank document types + scoping
        $this->assertEqualsCanonicalizing(
            ['Aadhaar', 'PAN', 'Address Proof', 'Bank Statements', 'Vehicle Documents'],
            $loanLead->getRequiredDocumentTypes()
        );

        $nonVehicleReq = LeadRequirement::create(['name' => 'Personal Loan', 'status' => 1]);
        $nonVehicleLead = Lead::create([
            'customer_id'         => $loanLead->customer_id,
            'lead_title'          => 'Personal Loan Lead',
            'lead_requirement_id' => $nonVehicleReq->lead_requirements_id,
            'created_by'          => $telecaller->id,
        ]);
        $this->assertEqualsCanonicalizing(
            ['Aadhaar', 'PAN', 'Address Proof', 'Bank Statements'],
            $nonVehicleLead->getRequiredDocumentTypes()
        );

        $docCtrl = new LeadDocumentController();
        $docReq = Request::create('/admin/lead-documents/store', 'POST', [
            'lead_id'       => $loanLead->lead_id,
            'document_type' => 'Aadhaar',
        ], [], [
            'document_file' => UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'),
        ]);
        $docRes = $docCtrl->store($docReq);
        $this->assertSame(200, $docRes->getStatusCode());

        $otherTelecaller = User::create(['name' => 'Other TC', 'email' => 'tc2@bank.test', 'password' => bcrypt('p'), 'branch_id' => $branch->id]);
        $otherTelecaller->assignRole('Telecaller');

        $this->assertCount(1, LeadDocument::forUser($manager)->get());
        $this->assertCount(1, LeadDocument::forUser($telecaller)->get());
        $this->assertCount(0, LeadDocument::forUser($otherTelecaller)->get());

        // Clean up uploaded fake file
        $doc = LeadDocument::first();
        if ($doc && file_exists(public_path($doc->file_path))) {
            @unlink(public_path($doc->file_path));
        }
    }
}
