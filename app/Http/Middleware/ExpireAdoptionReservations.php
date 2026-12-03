<?php

namespace App\Http\Middleware;

use App\Models\Adoption;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpireAdoptionReservations
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            Adoption::expireReservations();
        } catch (\PDOException $e) {
            report($e);
        }

        return $next($request);
    }
}
