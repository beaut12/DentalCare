<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ClinicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('clinic_user')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
