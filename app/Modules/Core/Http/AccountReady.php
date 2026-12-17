<?php

namespace App\Modules\Core\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun yang dinonaktifkan langsung keluar; password awal wajib diganti sebelum lanjut. */
class AccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return $request->expectsJson() ? response()->json(['message' => 'Akun Anda dinonaktifkan.', 'redirect' => route('login')], 401) : redirect()->route('login');
        }
        if ($user->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return $request->expectsJson() ? response()->json(['message' => 'Ganti password dulu.', 'redirect' => route('password.change')], 409) : redirect()->route('password.change');
        }

        return $next($request);
    }
}
