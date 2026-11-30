<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_pages_render_for_each_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@cargotrace.test')->firstOrFail();
        $operator = User::where('email', 'operator@cargotrace.test')->firstOrFail();
        $customer = User::where('email', 'customer@cargotrace.test')->firstOrFail();

        $shipment = Shipment::where('customer_id', $customer->id)->firstOrFail();

        foreach (['/dashboard', '/map', '/shipments', '/exceptions', '/notifications', "/shipments/{$shipment->id}"] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get('/shipments/create')->assertOk();
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/carriers')->assertOk();
        $this->actingAs($admin)->get('/locations')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->actingAs($admin)->get('/audit-logs')->assertOk();

        $this->actingAs($operator)->get('/dashboard')->assertOk();
        $this->actingAs($operator)->get('/map')->assertOk();
        $this->actingAs($operator)->get("/shipments/{$shipment->id}")->assertOk();
        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->get('/carriers')->assertForbidden();

        $this->actingAs($customer)->get('/dashboard')->assertOk();
        $this->actingAs($customer)->get('/shipments')->assertOk();
        $this->actingAs($customer)->get("/shipments/{$shipment->id}")->assertOk();
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customer)->get('/carriers')->assertForbidden();

        $foreign = Shipment::where('customer_id', '!=', $customer->id)->firstOrFail();
        $this->actingAs($customer)->get("/shipments/{$foreign->id}")->assertForbidden();
    }
}