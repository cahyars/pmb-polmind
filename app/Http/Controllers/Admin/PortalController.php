<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    /**
     * Menampilkan landing page Daftar Modul (SSO Hub).
     */
    public function index(Request $request)
    {
        $user = $request->user('web');
        $modules = $user->accessibleModules();

        // Jika hanya memiliki tepat 1 modul dan bukan admin, bisa langsung diarahkan
        // tapi tetap sediakan parameter ?all=1 jika ingin tetap melihat portal
        if (count($modules) === 1 && ! $user->isAdmin() && ! $request->boolean('all')) {
            return redirect($modules[0]['url']);
        }

        return view('admin.portal', compact('user', 'modules'));
    }
}
