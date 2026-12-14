<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $role ): Response
    {

        if ($role==='desk' && \App\Services\Hotel::can('reception','accounts')) {
            return $next($request);
        }
        if($request->user()->role !== $role || $request->user()->status !== 'active'){
            return redirect('dashboard');   
            
        }

        return $next($request);
    }
}
