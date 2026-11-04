<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chuyển mọi request GET/HEAD về đúng host trong APP_URL.
 *
 * Lý do: OAuth (Google/Facebook) lưu "state" trong session theo từng host.
 * Nếu người dùng mở localhost nhưng APP_URL là 127.0.0.1 (hoặc ngược lại),
 * callback sẽ rơi vào host khác và Socialite báo InvalidStateException.
 * Gom về một host duy nhất giúp đăng nhập social ổn định.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $appHost = parse_url($appUrl, PHP_URL_HOST);

        if (! $appHost || strcasecmp($request->getHost(), $appHost) === 0) {
            return $next($request);
        }

        // Chỉ redirect các request đọc; không làm mất dữ liệu POST.
        if (! $request->isMethodSafe()) {
            return $next($request);
        }

        return redirect()->away($appUrl.$request->getRequestUri(), 302);
    }
}
