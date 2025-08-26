<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Manufacturer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManufacturerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_manufacturers(): void
    {
        Manufacturer::factory(3)->create();

        $response = $this->getJson('/api/manufacturers');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'manufacturers' => [
                        '*' => ['id', 'name', 'description', 'image', 'is_active', 'is_featured', 'sort_order', 'country_id'],
                    ],
                    'pagination' => ['total', 'per_page', 'current_page', 'last_page'],
                ],
            ]);
    }

    public function test_can_show_manufacturer(): void
    {
        $m = Manufacturer::factory()->create();
        $response = $this->getJson("/api/manufacturers/{$m->id}");
        $response->assertOk()->assertJson(['success' => true, 'data' => ['id' => $m->id]]);
    }

    public function test_show_nonexistent_returns_404(): void
    {
        $response = $this->getJson('/api/manufacturers/999999');
        $response->assertNotFound();
    }

    public function test_unauthenticated_cannot_mutate(): void
    {
        $response = $this->postJson('/api/manufacturers', ['name' => 'Test']);
        $response->assertUnauthorized();
    }

    public function test_customer_forbidden_to_mutate(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/manufacturers', [
            'name' => 'Test',
            'slug' => 'test',
        ]);
        $response->assertForbidden();
    }

    public function test_admin_can_create_update_delete_manufacturer(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        // create
        $create = $this->postJson('/api/manufacturers', [
            'name' => 'New Manufacturer',
            'slug' => 'new-manufacturer',
            'description' => 'Desc',
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 5,
        ]);
        $create->assertCreated()->assertJson(['success' => true]);
        $id = $create->json('data.id');

        // update
        $update = $this->putJson("/api/manufacturers/{$id}", [
            'name' => 'Updated Name',
            'is_featured' => true,
        ]);
        $update->assertOk()->assertJson(['success' => true, 'data' => ['name' => 'Updated Name']]);

        // delete
        $delete = $this->deleteJson("/api/manufacturers/{$id}");
        $delete->assertOk()->assertJson(['success' => true]);
        $this->assertSoftDeleted('manufacturers', ['id' => $id]);
    }

    public function test_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $resp = $this->postJson('/api/manufacturers', [
            'name' => '',
            'image' => 'not-a-url',
            'sort_order' => -1,
        ]);
        $resp->assertStatus(422);
    }
}
