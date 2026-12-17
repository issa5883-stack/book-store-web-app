<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows the request only when an admin is logged in (session "admin_id"),
 * and shares the current admin with every view as $currentAdmin.
 * Others are sent to the admin sign-in page; API requests get 401 (guest) or 403 (regular user).
 */
class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Admin::find($request->session()->get('admin_id'));

        if (! $admin) {
            $request->session()->forget('admin_id');

            if ($request->expectsJson() || $request->is('api/*')) {
                abort($request->user() ? 403 : 401, __('Please sign in as an administrator.'));
            }

            return redirect()->route('admin.login')->with('error', __('Please sign in as an administrator.'));
        }

        $request->attributes->set('admin', $admin);
        View::share('currentAdmin', $admin);

        return $next($request);
    }
}
