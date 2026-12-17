{{-- Isian akun; $user null untuk form tambah --}}
@php
    // Isian lama hanya dipakai oleh form yang baru saja dikirim.
    $useOld = $user ? (int) old('_user_id') === $user->id : ! old('_user_id');
    $fieldValue = fn ($field, $default = null) => $useOld ? old($field, $default) : $default;

    $selectedRoles = $user ? $user->roleCodes() : ['operator'];
    if ($useOld && old('roles')) {
        $selectedRoles = (array) old('roles');
    } elseif ($useOld && old('role')) {
        $selectedRoles = [old('role')];
    }
@endphp
<div>
    <label class="{{ $label }}">Nama Lengkap</label>
    <input type="text" name="name" value="{{ $fieldValue('name', $user?->name) }}" required maxlength="255" class="{{ $input }}" placeholder="Nama petugas...">
</div>

<div>
    <label class="{{ $label }}">Email Login</label>
    <input type="email" name="email" value="{{ $fieldValue('email', $user?->email) }}" required maxlength="255" class="{{ $input }}" placeholder="nama@polmind.ac.id">
</div>

<div class="sm:col-span-2">
    <div class="flex items-center justify-between mb-1.5">
        <label class="{{ $label }} !mb-0">Peran & Akses Modul</label>
        <span class="text-xs text-slate-500">Bisa memilih lebih dari satu peran</span>
    </div>
    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        @foreach(\App\Models\User::ROLES as $value => $roleLabel)
            <label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 transition hover:border-polmind-primary hover:bg-slate-50/70 cursor-pointer">
                <input type="checkbox" name="roles[]" value="{{ $value }}"
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-polmind-primary focus:ring-polmind-primary"
                       @checked(in_array($value, (array) $selectedRoles, true))>
                <div class="text-xs">
                    <span class="font-medium text-slate-800 block">{{ $roleLabel }}</span>
                    <span class="text-slate-500 text-[11px] leading-tight block">
                        @if($value === 'admin') Akses penuh semua modul
                        @elseif($value === 'operator') Data camaba & berkas
                        @elseif($value === 'ketua_spmb') Jadwal, nomor & cetak tes
                        @elseif($value === 'pic_spmb') Input nilai seleksi
                        @elseif($value === 'keuangan') Approval & rekap bayar
                        @endif
                    </span>
                </div>
            </label>
        @endforeach
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 md:col-span-1">
    <div>
        <label class="{{ $label }}">Password {!! $user ? '<span class="font-semibold text-slate-400">(isi jika diganti)</span>' : '' !!}</label>
        <input type="password" name="password" @if(! $user) required @endif minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
    <div>
        <label class="{{ $label }}">Ulangi password</label>
        <input type="password" name="password_confirmation" @if(! $user) required @endif minlength="8" autocomplete="new-password" class="{{ $input }}">
    </div>
</div>
