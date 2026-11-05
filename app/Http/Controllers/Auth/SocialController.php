<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\SocialLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class SocialController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    public function redirect(string $provider): RedirectResponse
    {
        $this->guardProvider($provider);

        if (! $this->configured($provider)) {
            return redirect()->route('login')->with(
                'error',
                'Chưa cấu hình '.$this->label($provider).' OAuth. Thêm client ID/secret vào biến môi trường (Railway/VPS) hoặc .env rồi thử lại.'
            );
        }

        $driver = Socialite::driver($provider)
            ->redirectUrl($this->callbackUrl($provider));

        if ($provider === 'facebook') {
            $driver->scopes(['email']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, string $provider, SocialLoginService $socialLogin, CartService $cartService): RedirectResponse
    {
        $this->guardProvider($provider);

        if (! $this->configured($provider)) {
            return redirect()->route('login')->with('error', 'Chưa cấu hình '.$this->label($provider).' OAuth.');
        }

        // Người dùng bấm "Huỷ" hoặc nhà cung cấp từ chối quyền.
        if ($request->filled('error')) {
            $reason = mb_substr((string) ($request->query('error_description') ?: $request->query('error')), 0, 180);

            return redirect()->route('login')->with(
                'error',
                'Không thể đăng nhập bằng '.$this->label($provider).': '.$reason
            );
        }

        try {
            $socialUser = Socialite::driver($provider)
                ->redirectUrl($this->callbackUrl($provider))
                ->user();
        } catch (InvalidStateException $e) {
            report($e);

            return redirect()->route('login')->with(
                'error',
                'Phiên đăng nhập '.$this->label($provider).' đã hết hạn hoặc bị mở ở tab khác. '
                .'Vui lòng bấm lại nút đăng nhập.'
            );
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with(
                'error',
                'Đăng nhập bằng '.$this->label($provider).' thất bại. Vui lòng thử lại.'
                .(config('app.debug') ? ' ('.$e->getMessage().')' : '')
            );
        }

        $sessionId = $request->session()->getId();

        try {
            $user = $socialLogin->login($provider, $socialUser);
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with(
                'error',
                $e instanceof \Illuminate\Validation\ValidationException
                    ? $e->validator->errors()->first()
                    : 'Không thể đăng nhập bằng '.$this->label($provider).'.'
            );
        }

        Auth::login($user, true);
        $cartService->mergeGuestCart($sessionId);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('status', 'Đăng nhập thành công bằng '.$this->label($provider).'.');
    }

    private function guardProvider(string $provider): void
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);
    }

    private function configured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"))
            && filled(config("services.{$provider}.redirect"));
    }

    private function callbackUrl(string $provider): string
    {
        $url = (string) config("services.{$provider}.redirect");

        if (! preg_match('#^https?://#i', $url)) {
            $url = url($url);
        }

        return $url;
    }

    private function label(string $provider): string
    {
        return $provider === 'google' ? 'Google' : 'Facebook';
    }
}
