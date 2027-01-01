<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveApiAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            // Deactivated accounts cannot continue using previously issued tokens.
            $user->tokens()->delete();
            Auth::forgetGuards();

            return response()->json([
                'success' => false,
                'message' => 'This account is inactive. Contact an administrator.',
                'errors' => [],
            ], 403);
        }

        return $next($request);
    }
}
