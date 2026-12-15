<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\ProposalApiController;
use App\Models\Proposal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class ProposalRequirementResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('lead_requirements', function ($table) {
            $table->id('lead_requirements_id');
            $table->string('name');
            $table->softDeletes();
        });
    }

    public function test_proposal_response_includes_all_matching_requirement_ids_and_names(): void
    {
        DB::table('lead_requirements')->insert([
            ['lead_requirements_id' => 2, 'name' => 'Bulk SMS User'],
            ['lead_requirements_id' => 4, 'name' => 'Bulk Whatsapp user'],
        ]);

        $proposal = new Proposal([
            'lead_requirement_id' => 2,
            'lead_requirement_name' => 'Bulk SMS User, Bulk Whatsapp user',
        ]);

        $hydrateResponse = new ReflectionMethod(ProposalApiController::class, 'hydrateProposalResponse');
        $hydrateResponse->setAccessible(true);
        $responseProposal = $hydrateResponse->invoke(app(ProposalApiController::class), $proposal);
        $response = $responseProposal->toArray();

        $this->assertSame([2, 4], $response['lead_requirement_ids']);
        $this->assertSame([
            ['lead_requirements_id' => 2, 'name' => 'Bulk SMS User'],
            ['lead_requirements_id' => 4, 'name' => 'Bulk Whatsapp user'],
        ], $response['lead_requirements']);
    }
}
