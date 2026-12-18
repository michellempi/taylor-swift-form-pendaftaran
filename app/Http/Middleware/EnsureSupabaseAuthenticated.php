<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupabaseAuthenticated
{
    /**
     * Ensure the user has an active Supabase Auth session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $hasToken = filled($request->session()->get('supabase_access_token'));
        $bearerToken = $request->bearerToken();

        if (! $hasToken && ! filled($bearerToken)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Unauthenticated. Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()
                ->route('auth.login')
                ->with('auth_notice', 'Silakan login terlebih dahulu untuk mengelola data pendaftaran tiket.');
        }

        return $next($request);
    }
}
