<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Validasi hak akses berdasarkan role aplikasi & sinkronkan konteks user ke PostgreSQL.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        // Set session parameter PostgreSQL agar Trigger Audit Log mengenali aktor user
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT set_config('app.current_user_id', ?, false)", [(string) $user->id]);
            DB::statement("SELECT set_config('app.current_db_role', ?, false)", [$user->database_role_name]);
        }

        if (!empty($roles)) {
            $allowed = in_array($user->role, $roles, true)
                || (in_array('admin', $roles, true) && $user->isAdmin());

            if (!$allowed) {
                abort(403, 'Akses ditolak: Role Anda (' . $user->role_label . ') tidak memiliki izin ke halaman ini.');
            }
        }

        return $next($request);
    }
}
