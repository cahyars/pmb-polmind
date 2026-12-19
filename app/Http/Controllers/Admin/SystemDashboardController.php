<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdmissionWave;
use App\Models\Applicant;
use App\Models\Brochure;
use App\Models\ClassType;
use App\Models\DocumentType;
use App\Models\InformationSource;
use App\Models\PaymentMethod;
use App\Models\PmbYear;
use App\Models\RegistrationPath;
use App\Models\Role;
use App\Models\SelectionComponent;
use App\Models\Setting;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\CamabaWhatsAppGroup;
use Illuminate\Http\Request;

class SystemDashboardController extends Controller
{
    public function index(Request $request)
    {
        session(['active_admin_module' => 'admin']);

        $activePmbYear = PmbYear::where('is_active', true)->first();
        $waves = $activePmbYear
            ? AdmissionWave::where('pmb_year_id', $activePmbYear->id)->orderBy('start_date')->orderBy('id')->get()
            : collect();

        // Statistik Pengguna berdasarkan Role
        $totalUsers = User::count();
        $rolesCount = [
            'admin' => User::where('role', 'admin')->orWhereHas('roles', fn ($q) => $q->where('code', 'admin'))->count(),
            'operator' => User::where('role', 'operator')->orWhereHas('roles', fn ($q) => $q->where('code', 'operator'))->count(),
            'ketua_spmb' => User::where('role', 'ketua_spmb')->orWhereHas('roles', fn ($q) => $q->where('code', 'ketua_spmb'))->count(),
            'pic_spmb' => User::where('role', 'pic_spmb')->orWhereHas('roles', fn ($q) => $q->where('code', 'pic_spmb'))->count(),
            'keuangan' => User::where('role', 'keuangan')->orWhereHas('roles', fn ($q) => $q->where('code', 'keuangan'))->count(),
        ];

        // Hitungan Master Data
        $counts = [
            'prodi' => StudyProgram::count(),
            'jalur' => RegistrationPath::count(),
            'kelas' => ClassType::count(),
            'tes' => SelectionComponent::count(),
            'berkas' => DocumentType::count(),
            'bank' => PaymentMethod::count(),
            'sumber' => InformationSource::count(),
            'brosur' => Brochure::count(),
            'pmb_years' => PmbYear::count(),
            'waves' => AdmissionWave::count(),
            'siakad_synced' => Applicant::whereNotNull('synced_at')->count(),
        ];

        $hasSiakadToken = ! empty(Setting::get('siakad_api_token'));
        $whatsappGroupVisible = CamabaWhatsAppGroup::visibleUrl() !== null;
        $recentLogs = ActivityLog::latest()->take(6)->get();

        return view('admin.master-data.dashboard', compact(
            'activePmbYear',
            'waves',
            'totalUsers',
            'rolesCount',
            'counts',
            'hasSiakadToken',
            'whatsappGroupVisible',
            'recentLogs'
        ));
    }
}
