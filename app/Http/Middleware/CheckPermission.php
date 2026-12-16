<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckPermission
{
    /**
     * Izinkan akses jika pengguna memiliki salah satu permission yang diminta.
     *
     * Contoh pemakaian: middleware('permission:manage_complaint_reports,view_all_complaint_reports')
     * atau middleware('permission:manage_complaint_reports|view_all_complaint_reports').
     */
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        if (! Auth::check()) {
            return redirect('/login');
        }

        $permissions = collect($permissions)
            ->flatMap(fn ($permission) => preg_split('/[|,]/', (string) $permission))
            ->map(fn ($permission) => trim($permission))
            ->filter()
            ->values();

        if ($permissions->isEmpty()) {
            return $next($request);
        }

        $user = Auth::user();

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Unauthorized action.');
    }
}
