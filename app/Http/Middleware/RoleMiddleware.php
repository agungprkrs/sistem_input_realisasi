<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        // 1. Cek Autentikasi
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 2. Cek keaktifan akun
        if (!$user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.']);
        }

        // 3. Cek Hak Akses
        //    - admin lolos di semua route (akses penuh).
        //    - osm_service_manager lolos di route 'dmo' (mewarisi akses DMO).
        //    Lihat User::hasAccess() dan User::ROLE_INHERITS.
        if (empty($roles)) {
            return $next($request);
        }

        // Pengecualian: "!nama_role" menolak role tersebut walau mewarisi akses,
        // mis. role:dmo,osm_qc,!osm_service_manager
        $denied = array_map(fn ($r) => substr($r, 1), array_filter($roles, fn ($r) => str_starts_with($r, '!')));
        $roles  = array_values(array_filter($roles, fn ($r) => !str_starts_with($r, '!')));

        if (in_array($user->role, $denied, true)) {
            abort(403, 'Anda tidak memiliki hak akses (Unauthorized).');
        }

        if (!$user->hasAccess($roles)) {
            abort(403, 'Anda tidak memiliki hak akses (Unauthorized).');
        }

        return $next($request);
    }
}
