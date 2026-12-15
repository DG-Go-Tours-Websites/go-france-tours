<?php

namespace App\Http\Middleware;

use App\Support\Security\Sec;
use Closure;
use Illuminate\Http\Request;

/** When Admin > Security says "require two-factor", users with neither an authenticator app nor a passkey can only reach "My security". */
class RequireSecuritySetup
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('admin');
        if ($user && Sec::on('sec_require_2fa') && ! Sec::hasStrongSignIn($user)
            && ! str_starts_with((string) $request->route()?->getName(), 'admin.account.') && $request->route()?->getName() !== 'admin.logout') {
            return redirect()->route('admin.account.security')->with('status', 'Please turn on two-factor authentication or add a passkey to continue. Your administrator requires it.');
        }

        return $next($request);
    }
}
