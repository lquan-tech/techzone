<?php

namespace App\Services;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class SocialLoginService
{
    /**
     * Đăng nhập hoặc tạo tài khoản từ thông tin nhà cung cấp OAuth.
     */
    public function login(string $provider, SocialiteUser $socialUser): User
    {
        $providerUserId = trim((string) $socialUser->getId());

        if ($providerUserId === '') {
            throw ValidationException::withMessages([
                'email' => 'Nhà cung cấp không trả về mã người dùng. Vui lòng thử lại.',
            ]);
        }

        $email = $socialUser->getEmail();

        if (! $email) {
            throw ValidationException::withMessages([
                'email' => 'Tài khoản '.ucfirst($provider).' không chia sẻ email. '
                    .'Hãy cấp quyền email hoặc đăng nhập bằng mật khẩu.',
            ]);
        }

        $email = Str::lower(trim($email));

        return DB::transaction(function () use ($provider, $socialUser, $providerUserId, $email) {
            $account = SocialAccount::query()
                ->where('provider', $provider)
                ->where('provider_user_id', $providerUserId)
                ->first();

            if ($account?->user) {
                $account->fill(array_filter([
                    'email' => $email,
                    'name' => $socialUser->getName(),
                    'avatar' => $socialUser->getAvatar(),
                ], fn ($value) => filled($value)))->save();

                return $account->user;
            }

            // Dữ liệu cũ có thể còn bản ghi mồ côi nếu user đã bị xoá.
            $account?->delete();

            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $socialUser->getName() ?: Str::before($email, '@'),
                    'password' => Str::random(40),
                ]
            );

            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
                'email' => $email,
                'name' => $socialUser->getName(),
                'avatar' => $socialUser->getAvatar(),
            ]);

            return $user;
        });
    }
}
