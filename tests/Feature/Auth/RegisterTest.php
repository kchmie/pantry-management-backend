<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        Event::fake();

        $payload = [
            'name' => 'Jan Kowalski',
            'email' => 'Jan.Kowalski@Example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertCreated()
            ->assertJsonStructure(['id', 'name', 'email'])
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('password_confirmation')
            ->assertJson([
                'name' => 'Jan Kowalski',
                'email' => 'jan.kowalski@example.com',
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Jan Kowalski',
            'email' => 'jan.kowalski@example.com',
        ]);

        $user = User::where('email', 'jan.kowalski@example.com')->firstOrFail();
        $this->assertNotEquals('SecurePass123!', $user->password);
        $this->assertTrue(Hash::check('SecurePass123!', $user->password));
        $this->assertStringNotContainsString($user->password, $response->getContent());

        Event::assertDispatched(Registered::class);
    }

    public function test_registration_fails_when_required_fields_are_missing(): void
    {
        $response = $this->postJson('/api/register', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jan Kowalski',
            'email' => 'niepoprawny-email',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_fails_when_password_is_too_short(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jan Kowalski',
            'email' => 'jan@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_fails_when_password_is_not_confirmed(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Jan Kowalski',
            'email' => 'jan@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'InneHaslo123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_fails_when_email_already_exists(): void
    {
        User::factory()->create([
            'email' => 'istniejacy@example.com',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'Drugi Użytkownik',
            'email' => 'ISTNIEJACY@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('users', 1);
    }
}
