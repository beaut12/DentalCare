<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DentistOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->session()->get('clinic_user');

        if (!$user || ($user['role'] ?? '') !== 'Dentist') {
            abort(403, 'Access denied. Only the Dentist can manage Services.');
        }

        return $next($request);
    }
}
