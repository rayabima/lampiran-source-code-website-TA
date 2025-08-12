<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Response; // Or use Symfony\Component\HttpFoundation\Response if preferred

class UpdateLastLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            Auth::user()->updateLastLogin();
        }
        return $next($request);
    }
    
}