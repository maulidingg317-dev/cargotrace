<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_creates_a_customer_with_a_hashed_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'new.customer@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['message', 'user' => ['id', 'name', 'email', 'role'], 'token']);

        $user = User::where('email', 'new.customer@example.test')->firstOrFail();

        $this->assertSame('customer', $user->role->value);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertNotSame('secret-password', $user->password);
    }

    public function test_api_login_returns_a_token_for_valid_credentials(): void
    {
        User::factory()->operator()->create([
            'email' => 'operator@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'operator@example.test',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token', 'token_type', 'user']);
    }

    public function test_api_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'user@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_api_endpoints_require_authentication(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized();
        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
    }

    public function test_web_login_authenticates_and_redirects_to_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'web.user@example.test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'web.user@example.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_web_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'web.user@example.test',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => 'web.user@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_web_registration_only_creates_customer_accounts(): void
    {
        $this->post('/register', [
            'name' => 'Registered Customer',
            'email' => 'registered@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'registered@example.test',
            'role' => 'customer',
        ]);
    }
}