<?php

namespace App\Http\Middleware;

use App\Services\RestaurantImpersonationLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogRestaurantImpersonationActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! $request->hasSession()) {
                return;
            }

            $session = $request->session();

            $logId = $session->get('impersonate_log_id');
            $impersonateUserId = $session->get('impersonate_user_id');

            if (! $logId || ! $impersonateUserId) {
                return;
            }

            app(RestaurantImpersonationLogService::class)
                ->logRequest((int) $logId, $request);

        } catch (Throwable $e) {
            report($e);
        }
    }
}

// namespace App\Http\Middleware;

// use App\Services\RestaurantImpersonationLogService;
// use Closure;
// use Illuminate\Http\Request;
// use Symfony\Component\HttpFoundation\Response;

// class LogRestaurantImpersonationActivity
// {
//     public function handle(Request $request, Closure $next): Response
//     {
//         return $next($request);
//     }

//     public function terminate(Request $request, Response $response): void
//     {
//         $logId = session('impersonate_log_id');

//         if (! $logId || ! session('impersonate_user_id')) {
//             return;
//         }

//         app(RestaurantImpersonationLogService::class)->logRequest((int) $logId, $request);
//     }
// }


