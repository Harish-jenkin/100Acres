<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPropertyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_a_published_property(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = $this->createProperty($owner, 'approved');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/v1/properties/{$property->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Listing deleted.');

        $this->assertSoftDeleted('properties', ['id' => $property->id]);
    }

    public function test_editing_a_published_property_queues_it_for_review(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = $this->createProperty($owner, 'approved');

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/v1/properties/{$property->id}/steps/1", [
                'transaction_type' => 'rent',
            ])
            ->assertOk()
            ->assertJsonPath('data.property.status', 'pending');

        $this->assertDatabaseHas('moderation_logs', [
            'property_id' => $property->id,
            'action' => 'resubmitted',
            'from_status' => 'approved',
            'to_status' => 'pending',
        ]);
    }

    private function createProperty(User $owner, string $status): Property
    {
        return Property::create([
            'public_ref' => 'PA' . random_int(100000, 999999),
            'user_id' => $owner->id,
            'transaction_type' => 'sell',
            'listing_type' => 'buy',
            'status' => $status,
        ]);
    }
}
