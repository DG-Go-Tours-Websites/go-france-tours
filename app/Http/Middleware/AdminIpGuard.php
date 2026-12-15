<?php

namespace App\Http\Middleware;

use App\Services\BruteForce;
use Closure;
use Illuminate\Http\Request;

/** Refuses the admin sign-in screens to an IP that is blocked (too many failed sign-ins, or listed by the shared threat network). */
class AdminIpGuard
{
    public function __construct(private BruteForce $guard) {}

    public function handle(Request $request, Closure $next)
    {
        $block = $this->guard->blockFor($request);
        if ($block) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Too many failed sign-in attempts. Try again later.'], 403);
            }

            return response()->view('admin.blocked', ['until' => $block->blocked_until], 403);
        }

        return $next($request);
    }
}
