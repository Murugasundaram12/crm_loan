<?php

namespace Tests\Feature;

use App\Models\Coordination;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoordinationVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('coordinations', function ($table) {
            $table->id('coordination_id');
            $table->string('title');
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->text('link')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_any_authenticated_staff_can_list_coordinations_created_by_any_staff(): void
    {
        $firstId = $this->createCoordination('Created by staff one', 1);
        $secondId = $this->createCoordination('Created by staff two', 2);

        $viewer = new User;
        $viewer->forceFill(['id' => 3]);

        $this->assertEqualsCanonicalizing(
            [$firstId, $secondId],
            Coordination::visibleToAllStaff($viewer)->pluck('coordination_id')->all()
        );
        $this->assertCount(0, Coordination::visibleToAllStaff(null)->get());
    }

    private function createCoordination(string $title, int $createdBy): int
    {
        $now = now();

        return DB::table('coordinations')->insertGetId([
            'title' => $title,
            'created_by' => $createdBy,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'coordination_id');
    }
}
