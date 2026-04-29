<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsProvider
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user || !$user->isProvider()) {
            return response()->json([
                'message' => 'Only service providers can access this endpoint.'
            ], 403);
        }
        
        return $next($request);
    }
}