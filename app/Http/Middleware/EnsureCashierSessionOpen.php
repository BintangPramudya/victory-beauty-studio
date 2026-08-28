<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCashierSessionOpen
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Check if the user is a cashier/admin who needs a session
        if ($user) {
            $hasOpenSession = \App\Models\CashierSession::where('user_id', $user->id)
                ->where('status', 'open')
                ->exists();

            if (!$hasOpenSession) {
                // If this is an AJAX request (e.g. from POS checkout), return 403 or 400
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Silakan Buka Kasir terlebih dahulu.'], 403);
                }
                
                return redirect()->route('pos.session.create');
            }
        }

        return $next($request);
    }
}
