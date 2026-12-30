<?php

namespace Tests\Feature\Auth;

use GuzzleHttp\Psr7\Request;
use App\Models\OAuthAccount;
use App\Models\User;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleDriver(object $userOrException): void
    {
        $provider = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);

        if ($userOrException instanceof \Throwable) {
            $provider->shouldReceive('user')->once()->andThrow($userOrException);
        } else {
            $provider->shouldReceive('user')->once()->andReturn($userOrException);
        }

        Socialite::shouldReceive('driver')
            ->with('google')
            ->once()
            ->andReturn($provider);
    }

    private function makeSocialiteUser(
        string $id = 'google-123',
        string $email = 'anna@example.com',
        string $name = 'Anna Nowak',
        bool $emailVerified = true
    ): SocialiteUser {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn($name);
        $socialiteUser->shouldReceive('getRaw')->andReturn([
            'email_verified' => $emailVerified,
        ]);

        return $socialiteUser;
    }

    public function test_google_callback_creates_and_logs_in_new_user(): void
    {
        $this->mockGoogleDriver($this->makeSocialiteUser());

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(config('app.frontend_url'));

        $this->assertDatabaseHas('users', [
            'email' => 'anna@example.com',
            'name' => 'Anna Nowak',
        ]);

        $this->assertDatabaseHas('oauth_accounts', [
            'provider' => 'google',
            'provider_user_id' => 'google-123',
        ]);

        $user = User::where('email', 'anna@example.com')->first();
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_google_callback_logs_in_existing_oauth_user_without_creating_duplicate(): void
    {
        $user = User::factory()->create([
            'email' => 'istniejacy@example.com',
        ]);

        OAuthAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-existing-1',
        ]);

        $this->mockGoogleDriver($this->makeSocialiteUser(
            id: 'google-existing-1',
            email: 'istniejacy@example.com',
            name: 'Istniejacy User'
        ));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(config('app.frontend_url'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('oauth_accounts', 1);
    }

    public function test_google_callback_redirects_with_error_when_cancelled_with_valid_state(): void
    {
        $response = $this->withSession(['state' => 'valid-state'])
            ->get('/auth/google/callback?error=access_denied&state=valid-state');

        $response->assertRedirect(config('app.frontend_url').'?error=GOOGLE_AUTH_CANCELLED');
        $this->assertGuest('web');
    }

    public function test_google_callback_redirects_with_error_when_cancelled_with_invalid_state(): void
    {
        $response = $this->withSession(['state' => 'valid-state'])
            ->get('/auth/google/callback?error=access_denied&state=wrong-state');

        $response->assertRedirect(config('app.frontend_url').'?error=INVALID_OAUTH_STATE');
        $this->assertGuest('web');
    }

    public function test_google_callback_handles_invalid_state_exception(): void
    {
        $this->mockGoogleDriver(new InvalidStateException());

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(config('app.frontend_url').'?error=INVALID_OAUTH_STATE');
        $this->assertGuest('web');
    }

    public function test_google_callback_handles_transfer_exception(): void
    {
        $this->mockGoogleDriver(
            new TransferException('Network error', new Request('GET', 'https://accounts.google.com'))
        );

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(config('app.frontend_url').'?error=GOOGLE_AUTH_FAILED');
        $this->assertGuest('web');
    }

    public function test_google_callback_rejects_when_email_belongs_to_existing_non_oauth_account(): void
    {
        User::factory()->create([
            'email' => 'zajety@example.com',
        ]);

        $this->mockGoogleDriver($this->makeSocialiteUser(
            id: 'google-new-999',
            email: 'zajety@example.com'
        ));

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(config('app.frontend_url').'?error=ACCOUNT_ALREADY_EXISTS');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('oauth_accounts', 0);
        $this->assertGuest('web');
    }
}
