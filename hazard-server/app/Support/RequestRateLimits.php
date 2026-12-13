<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RequestRateLimits
{
    public static function register(): void
    {
        RateLimiter::for('auth-login', function (Request $request): array {
            $limits = [Limit::perMinute(10)->by('source:'.$request->ip())];
            if ($account = self::accountKey($request)) {
                $limits[] = Limit::perMinutes(15, 20)->by($account)
                    ->after(fn (Response $response) => $response->getStatusCode() === 422);
            }

            return $limits;
        });

        RateLimiter::for('recovery-request', function (Request $request): array {
            $limits = [Limit::perMinute(5)->by('source:'.$request->ip())];
            if ($account = self::accountKey($request)) {
                $limits[] = Limit::perHour(5)->by($account);
            }

            return $limits;
        });

        foreach (['admin-write' => 30, 'admin-read' => 60, 'private-evidence' => 60] as $name => $maximum) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($maximum)->by(
                $request->user() ? 'actor:'.$request->user()->id : 'source:'.$request->ip()
            ));
        }

        RateLimiter::for('public-media', fn (Request $request) => Limit::perMinute(60)->by('source:'.$request->ip()));
    }

    private static function accountKey(Request $request): ?string
    {
        $email = $request->input('email');
        if (! is_string($email) || strlen($email) > 255 || trim($email) === '') {
            return null;
        }

        return 'account:'.hash_hmac('sha256', strtolower(trim($email)), (string) config('app.key'));
    }
}
