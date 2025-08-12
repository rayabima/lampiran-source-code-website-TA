<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(\Illuminate\Http\Request $request, \Closure $next, string $role)
    {
        if (!\Illuminate\Support\Facades\Auth::check()) {
            return redirect()->route('login');
        }
        
        if (\Illuminate\Support\Facades\Auth::user()->role !== $role) {
            abort(403, 'Unauthorized access');
        }
        
        return $next($request);
    }
}