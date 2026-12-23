<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerIsApproved
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->isApprovedSeller(),
            403,
            'Satıcı paneli, mağaza başvurunuz onaylandığında açılır.',
        );

        return $next($request);
    }
}
