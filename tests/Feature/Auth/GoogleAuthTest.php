<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;
use GuzzleHttp\Psr7\Request;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK_URL = '/auth/google/callback';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.frontend_url' => 'http://localhost:3000']);
    }

    private function mockGoogleUser(
        string $id = 'google-123456',
        string $email = 'anna@example.com',
        string $name = 'Anna Nowak',
        bool   $emailVerified = true
    ): void
    {
        $abstractUser = Mockery::mock(SocialiteUser::class);
        $abstractUser->shouldReceive('getId')->andReturn($id);
        $abstractUser->shouldReceive('getEmail')->andReturn($email);
        $abstractUser->shouldReceive('getName')->andReturn($name);
        $abstractUser->shouldReceive('getRaw')->andReturn(['email_verified' => $emailVerified,]);

        Socialite::shouldReceive('driver->user')
            ->once()
            ->andReturn($abstractUser);
    }

    public function test_user_can_register_via_google_oauth(): void
    {
        $this->mockGoogleUser(
            id: 'google-111',
            email: 'Anna.Nowak@Example.com',
            name: 'Anna Nowak',
            emailVerified: true
        );

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'name' => 'Anna Nowak',
            'email' => 'anna.nowak@example.com',
            'password' => null,
        ]);

        $this->assertDatabaseHas('oauth_accounts', [
            'provider' => 'google',
            'provider_user_id' => 'google-111',
        ]);
    }

    public function test_returning_google_user_does_not_create_duplicate_account(): void
    {
        $user = User::factory()->create([
            'email' => 'anna@example.com',
            'password' => null,
        ]);

        $user->oauthAccounts()->create([
            'provider' => 'google',
            'provider_user_id' => 'google-111',
        ]);

        $this->mockGoogleUser(
            id: 'google-111',
            email: 'anna@example.com',
            name: 'Anna Nowak',
            emailVerified: true
        );

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('oauth_accounts', 1);
    }

    public function test_google_registration_blocks_existing_email_account(): void
    {
        User::factory()->create([
            'email' => 'zajety@example.com',
        ]);

        $this->mockGoogleUser(
            id: 'google-222',
            email: 'zajety@example.com',
            name: 'Inna Osoba',
            emailVerified: true
        );

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000?error=ACCOUNT_ALREADY_EXISTS');
        $this->assertGuest();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('oauth_accounts', 0);
    }

    public function test_google_callback_handles_unverified_email(): void
    {
        $this->mockGoogleUser(
            id: 'google-333',
            email: 'unverified@example.com',
            name: 'Test User',
            emailVerified: false
        );

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000?error=GOOGLE_EMAIL_NOT_VERIFIED');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_handles_invalid_state_exception(): void
    {
        Socialite::shouldReceive('driver->user')
            ->once()
            ->andThrow(new InvalidStateException());

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000?error=INVALID_OAUTH_STATE');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_handles_transfer_exception(): void
    {
        Socialite::shouldReceive('driver->user')
            ->once()
            ->andThrow(new TransferException(
                'Connection failed',
                new Request('GET', 'https://oauth2.googleapis.com/token')
            ));

        $response = $this->get(self::CALLBACK_URL);

        $response->assertRedirect('http://localhost:3000?error=GOOGLE_AUTH_FAILED');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_handles_cancelled_auth(): void
    {
        $response = $this->withSession(['state' => 'valid-state'])
            ->get(self::CALLBACK_URL . '?error=access_denied&state=valid-state');

        $response->assertRedirect('http://localhost:3000?error=GOOGLE_AUTH_CANCELLED');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
