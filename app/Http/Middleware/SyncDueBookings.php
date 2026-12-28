<?php

namespace App\Http\Middleware;

use App\Services\BookingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncDueBookings
{
    public function __construct(private BookingService $bookings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->bookings->syncDue();

        return $next($request);
    }
}
