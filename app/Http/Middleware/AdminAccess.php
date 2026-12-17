<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengamanan akses panel admin & modul:
 * - Menendang akun non-aktif
 * - Membatasi akses per modul sesuai role akun
 * - Mendukung role admin, operator, ketua_spmb, pic_spmb, dan keuangan
 */
class AdminAccess
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user('web');

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors('Akun Anda dinonaktifkan. Hubungi Admin PMB.');
        }

        // Akun multi-peran hanya mendapat gabungan halaman dari peran-perannya, tidak lebih.
        if ($user && ! $user->canOpenRoute((string) $request->route()?->getName())) {
            if ($request->routeIs('admin.dashboard')) {
                return redirect()->to($this->homeFor($user));
            }

            abort(403, 'Akun ' . $user->role_label . ' tidak memiliki akses ke halaman ini.');
        }

        // Pengecekan parameter role middleware
        if ($role === 'admin' && ! $user?->isAdmin()) {
            abort(403, 'Halaman ini hanya dapat diakses Admin PMB.');
        }

        if ($role === 'spmb' && ! $user?->isAdmin() && ! $user?->isSelectionChair()) {
            abort(403, 'Halaman ini hanya dapat diakses Admin PMB dan Ketua SPMB.');
        }

        if ($role === 'pic' && ! $user?->isAdmin() && ! $user?->isSelectionChair() && ! $user?->isSelectionPic()) {
            abort(403, 'Halaman ini hanya dapat diakses oleh PIC Tes SPMB.');
        }

        if ($role === 'keuangan' && ! $user?->isAdmin() && ! $user?->isFinance()) {
            abort(403, 'Halaman ini hanya dapat diakses oleh Keuangan PMB.');
        }

        return $next($request);
    }

    /**
     * Halaman awal akun tanpa akses dashboard PMB.
     */
    private function homeFor(User $user): string
    {
        return match (true) {
            $user->isExclusively('ketua_spmb') => route('admin.spmb.groups.index'),
            $user->isExclusively('pic_spmb') => route('admin.pic.index'),
            $user->isExclusively('keuangan') => route('admin.keuangan.dashboard'),
            default => route('admin.portal'),
        };
    }
}
