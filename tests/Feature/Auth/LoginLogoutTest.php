<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials_and_session_is_created(): void
    {
        $user = User::factory()->create([
            'email' => 'jan@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->get('/sanctum/csrf-cookie');

        $response = $this->withHeader('Origin', 'http://localhost:5173')
            ->withHeader('X-CSRF-TOKEN', csrf_token())
            ->postJson('/api/login', [
                'email' => 'jan@example.com',
                'password' => 'Secret123!',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Login successful',
            ]);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_rejects_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'jan@example.com',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'jan@example.com',
            'password' => 'ZleHaslo123!',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid email or password',
            ]);

        $this->assertGuest('web');
    }

    public function test_login_rejects_non_existent_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nieistnieje@example.com',
            'password' => 'Secret123!',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid email or password',
            ]);

        $this->assertGuest('web');
    }

    public function test_login_validates_required_fields(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertGuest('web');
    }

    public function test_authenticated_user_can_access_protected_endpoint(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'id' => $user->id,
                'email' => $user->email,
            ]);
    }

    public function test_guest_cannot_access_protected_endpoint(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Secret123!'),
        ]);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->get('/sanctum/csrf-cookie');

        $this->withHeader('Origin', 'http://localhost:5173')
            ->withHeader('X-CSRF-TOKEN', csrf_token())
            ->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'Secret123!',
            ])->assertStatus(200);

        $oldSessionId = session()->getId();

        $logoutResponse = $this->withHeader('Origin', 'http://localhost:5173')
            ->withHeader('X-CSRF-TOKEN', csrf_token())
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Logout successful',
            ]);

        $this->assertGuest('web');
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->app['auth']->forgetGuards();
        $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/user')
            ->assertStatus(401);
    }
}
