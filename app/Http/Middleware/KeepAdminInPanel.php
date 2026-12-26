<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KeepAdminInPanel
{
    /**
     * The customer website is not for admins: send them to the admin panel.
     * Links to a single ad open that ad's review page instead.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            return $next($request);
        }

        if ($request->routeIs('public.ad.show', 'advertisements.show')) {
            return redirect()->route('admin.moderation.show', $request->route('id'));
        }

        return redirect()->route('admin.dashboard');
    }
}
