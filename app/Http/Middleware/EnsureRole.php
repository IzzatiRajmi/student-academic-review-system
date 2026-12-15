<?php

namespace App\Http\Middleware;

use App\Models\ReviewRequest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user->role !== $role) {
            return redirect()->route($user->homeRoute())
                ->with('error', 'You do not have permission to access that page.');
        }

        ReviewRequest::releaseStale();

        return $next($request);
    }
}