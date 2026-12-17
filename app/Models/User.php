<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    protected string $activityLabel = 'Akun panel';

    protected array $activityIgnore = ['applicants_seen_at'];

    /**
     * 5 Peran sistem:
     * - admin: Admin PMB (akses penuh ke seluruh sistem tanpa terkecuali)
     * - operator: Operator PMB (operasional pendaftaran & verifikasi berkas)
     * - ketua_spmb: Ketua SPMB (manajemen jadwal, peserta, kelompok, kelulusan)
     * - pic_spmb: PIC SPMB (pengawas/penguji tes untuk input nilai)
     * - keuangan: Keuangan PMB (approval pembayaran, rekap formulir & daftar ulang)
     */
    public const ROLES = [
        'admin' => 'Admin PMB',
        'operator' => 'Operator PMB',
        'ketua_spmb' => 'Ketua SPMB',
        'pic_spmb' => 'PIC SPMB',
        'keuangan' => 'Keuangan PMB',
    ];

    /**
     * Halaman yang dibuka oleh peran Ketua SPMB.
     */
    public const SELECTION_CHAIR_ROUTES = [
        'admin.portal',
        'admin.spmb.*',
        'admin.pic.*',
        'admin.selections.*',
        'admin.re-registrations.*',
        'admin.nim.*',
        'admin.documents.file',
        'admin.logout',
        'admin.pmb-year.select',
    ];

    /**
     * Halaman yang dibuka oleh peran PIC SPMB.
     */
    public const SELECTION_PIC_ROUTES = [
        'admin.portal',
        'admin.pic.*',
        'admin.logout',
        'admin.pmb-year.select',
    ];

    /**
     * Halaman yang dibuka oleh peran Keuangan PMB.
     */
    public const FINANCE_ROUTES = [
        'admin.portal',
        'admin.keuangan.*',
        'admin.payments.*',
        'admin.invoices.*',
        'admin.reports.*',
        'admin.payment-methods.*',
        'admin.logout',
        'admin.pmb-year.select',
    ];

    protected $fillable = [
        'name',
        'email',
        'role',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'applicants_seen_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function assignedSchedules(): BelongsToMany
    {
        return $this->belongsToMany(SelectionSchedule::class, 'selection_schedule_user')->withTimestamps();
    }

    /**
     * Kode-kode komponen tes seleksi yang ditugaskan kepada PIC ini.
     * Admin PMB dan Ketua SPMB otomatis memiliki akses ke semua komponen tes.
     *
     * @return list<string>
     */
    public function assignedComponentCodes(?AdmissionWave $wave = null): array
    {
        if ($this->isAdmin() || $this->isSelectionChair()) {
            return SelectionComponent::where('is_active', true)->pluck('code')->all();
        }

        $query = $this->assignedSchedules()->with('component');
        if ($wave) {
            $query->where('admission_wave_id', $wave->id);
        }

        return $query->get()
            ->pluck('component.code')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Cek apakah user bertugas sebagai PIC untuk komponen tertentu (contoh: WAWANCARA, TPA, FISIK, MCU).
     */
    public function isPicFor(string $componentCode, ?AdmissionWave $wave = null): bool
    {
        if ($this->isAdmin() || $this->isSelectionChair()) {
            return true;
        }

        return in_array(strtoupper($componentCode), $this->assignedComponentCodes($wave), true);
    }

    /**
     * Mengambil seluruh kode role yang dimiliki user (dari tabel pivot dan fallback kolom role).
     *
     * @return list<string>
     */
    public function roleCodes(): array
    {
        if ($this->relationLoaded('roles')) {
            $codes = $this->roles->pluck('code')->all();
        } else {
            $codes = $this->roles()->pluck('code')->all();
        }

        if ($this->role && ! in_array($this->role, $codes, true)) {
            $codes[] = $this->role;
        }

        return array_values(array_unique($codes));
    }

    /**
     * Mengecek apakah user memiliki salah satu role yang diminta.
     * Admin PMB otomatis memiliki akses ke semua peran.
     */
    public function hasRole(string|array $role): bool
    {
        $roles = (array) $role;
        $myCodes = $this->roleCodes();

        if (in_array('admin', $myCodes, true) || $this->role === 'admin') {
            return true;
        }

        return ! empty(array_intersect($roles, $myCodes));
    }

    /**
     * Mengecek kepemilikan role secara eksplisit tanpa bypass admin.
     */
    public function hasExactRole(string $role): bool
    {
        return in_array($role, $this->roleCodes(), true) || $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasExactRole('admin');
    }

    public function isOperator(): bool
    {
        return $this->hasExactRole('operator');
    }

    public function isSelectionChair(): bool
    {
        return $this->hasExactRole('ketua_spmb');
    }

    public function isSelectionPic(): bool
    {
        return $this->hasExactRole('pic_spmb');
    }

    public function isFinance(): bool
    {
        return $this->hasExactRole('keuangan');
    }

    /**
     * Mengecek apakah user HANYA memiliki peran tertentu (bukan admin dan bukan multi-role lainnya).
     */
    public function isExclusively(string $role): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        $codes = $this->roleCodes();

        return count($codes) === 1 && in_array($role, $codes, true);
    }

    /**
     * Pola route yang boleh dibuka akun ini: gabungan halaman dari setiap perannya.
     * Null berarti tidak dibatasi (Admin PMB dan Operator PMB; halaman khusus admin tetap dijaga di route).
     *
     * @return list<string>|null
     */
    public function allowedRoutePatterns(): ?array
    {
        $codes = $this->roleCodes();

        if (array_intersect(['admin', 'operator'], $codes)) {
            return null;
        }

        return array_values(array_unique(array_merge(
            in_array('ketua_spmb', $codes, true) ? self::SELECTION_CHAIR_ROUTES : [],
            in_array('pic_spmb', $codes, true) ? self::SELECTION_PIC_ROUTES : [],
            in_array('keuangan', $codes, true) ? self::FINANCE_ROUTES : [],
        )));
    }

    /**
     * Apakah peran akun ini mencakup route tersebut, contoh canOpenRoute('admin.applicants.show').
     */
    public function canOpenRoute(string $routeName): bool
    {
        $patterns = $this->allowedRoutePatterns();

        return $patterns === null || Str::is($patterns, $routeName);
    }

    public function getRoleLabelAttribute(): string
    {
        $codes = $this->roleCodes();
        if (empty($codes)) {
            return self::ROLES[$this->role] ?? ucfirst((string) $this->role);
        }

        return collect($codes)
            ->map(fn ($code) => self::ROLES[$code] ?? ucfirst($code))
            ->implode(', ');
    }

    /**
     * Daftar modul yang berhak diakses oleh akun ini.
     *
     * @return list<array{
     *     key: string,
     *     title: string,
     *     subtitle: string,
     *     description: string,
     *     url: string,
     *     icon: string,
     *     badge?: ?string,
     *     badge_count?: int
     * }>
     */
    public function accessibleModules(): array
    {
        $modules = [];

        // 1. Modul Operasional PMB
        if ($this->hasRole(['admin', 'operator'])) {
            $modules[] = [
                'key' => 'pmb',
                'title' => 'SIM Penerimaan Mahasiswa Baru',
                'subtitle' => 'Operasional PMB',
                'description' => 'Kelola data pendaftar camaba, verifikasi berkas persyaratan, registrasi walk-in, follow-up, dan pengumuman.',
                'url' => route('admin.dashboard'),
                'icon' => 'users',
                'color' => 'sky',
            ];
        }

        // 2. Modul SPMB & Seleksi
        if ($this->hasRole(['admin', 'ketua_spmb'])) {
            $modules[] = [
                'key' => 'spmb',
                'title' => 'SIM Seleksi Penerimaan Mahasiswa Baru',
                'subtitle' => 'SPMB & Seleksi',
                'description' => 'Manajemen jadwal tes seleksi, pembagian kelompok, penomoran peserta, cetak dokumen ujian, dan penetapan hasil.',
                'url' => route('admin.spmb.groups.index', ['module' => 'spmb']),
                'icon' => 'academic-cap',
                'color' => 'indigo',
            ];
        }

        // 3. Modul Penilaian PIC SPMB
        if ($this->hasRole(['admin', 'ketua_spmb', 'pic_spmb'])) {
            if ($this->isAdmin() || $this->isSelectionChair()) {
                $targetUrl = route('admin.pic.hub', ['module' => 'pic']);
            } else {
                $assigned = $this->assignedComponentCodes();
                $hasWawancara = in_array('WAWANCARA', $assigned, true);
                $hasOthers = ! empty(array_diff($assigned, ['WAWANCARA']));

                $targetUrl = ($hasWawancara && ! $hasOthers)
                    ? route('admin.pic.interview.index', ['module' => 'pic'])
                    : (in_array('WAWANCARA', $assigned, true)
                        ? route('admin.pic.interview.index', ['module' => 'pic'])
                        : route('admin.pic.index', ['module' => 'pic']));
            }

            $modules[] = [
                'key' => 'pic',
                'title' => 'SIM Penilaian Seleksi Masuk',
                'subtitle' => 'PIC Tes SPMB',
                'description' => 'Antarmuka pengawas dan penguji untuk input nilai tes seleksi per kelompok dan jadwal yang ditugaskan.',
                'url' => $targetUrl,
                'icon' => 'clipboard-document-check',
                'color' => 'teal',
            ];
        }

        // 4. Modul Keuangan PMB
        if ($this->hasRole(['admin', 'keuangan'])) {
            $modules[] = [
                'key' => 'keuangan',
                'title' => 'SIM Keuangan & Pembayaran PMB',
                'subtitle' => 'Keuangan PMB',
                'description' => 'Verifikasi bukti pembayaran formulir & daftar ulang (SPI, UKT), monitoring tagihan, skema cicilan, dan rekap keuangan.',
                'url' => route('admin.keuangan.dashboard', ['module' => 'keuangan']),
                'icon' => 'banknotes',
                'color' => 'emerald',
            ];
        }

        // 5. Modul Pengaturan & Master Data
        if ($this->isAdmin()) {
            $modules[] = [
                'key' => 'admin',
                'title' => 'SIM Pengaturan & Master Data',
                'subtitle' => 'Master & Sistem',
                'description' => 'Konfigurasi master data PMB, komponen biaya, kelola akun multi-peran, log aktivitas, dan token integrasi API SIAKAD.',
                'url' => route('admin.system.dashboard'),
                'icon' => 'cog-6-tooth',
                'color' => 'slate',
            ];
        }

        return $modules;
    }
}
