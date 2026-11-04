<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SocialLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_user_from_a_google_account(): void
    {
        $user = $this->service()->login('google', $this->socialUser());

        $this->assertSame('customer@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_user_id' => 'google-123',
        ]);
    }

    public function test_it_reuses_the_same_account_on_repeated_login(): void
    {
        $service = $this->service();

        $first = $service->login('facebook', $this->socialUser());
        $second = $service->login('facebook', $this->socialUser(['name' => 'Tên mới']));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, User::count());
        $this->assertSame(1, SocialAccount::count());
        $this->assertSame('Tên mới', SocialAccount::first()->name);
    }

    public function test_it_links_a_social_account_to_an_existing_email(): void
    {
        $existing = User::factory()->create(['email' => 'customer@example.com']);

        $user = $this->service()->login('google', $this->socialUser());

        $this->assertSame($existing->id, $user->id);
        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $existing->id,
            'provider' => 'google',
        ]);
    }

    public function test_it_rejects_a_social_account_without_email(): void
    {
        $this->expectException(ValidationException::class);

        $this->service()->login('facebook', $this->socialUser(['email' => null]));
    }

    private function service(): SocialLoginService
    {
        return app(SocialLoginService::class);
    }

    private function socialUser(array $overrides = []): SocialiteUser
    {
        return (new SocialiteUser)->map(array_merge([
            'id' => 'google-123',
            'name' => 'Khách hàng',
            'email' => 'customer@example.com',
            'avatar' => 'https://example.com/avatar.jpg',
        ], $overrides));
    }
}
