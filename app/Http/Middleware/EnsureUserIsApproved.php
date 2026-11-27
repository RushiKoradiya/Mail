<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isApproved()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'pending_approval',
                'message' => 'Your account is waiting for admin approval.',
            ], 403);
        }

        return redirect()->route('pending');
    }
}
