@extends('layouts.admin')

@section('title', 'Kelola Akun & Hak Akses')
@section('page_title', 'Kelola Akun & Hak Akses')
@section('page_subtitle', 'Manajemen akun petugas, penugasan peran (multi-role), dan hak akses modul sistem.')

@section('content')
@php
    $input = 'mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-polmind-blue focus:ring-4 focus:ring-blue-100';
    $label = 'text-sm font-semibold text-slate-700';
    $currentUser = auth('web')->user();
@endphp

<div class="space-y-8">
    @include('admin.users.partials.tabs')

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach(\App\Models\User::ROLES as $role => $roleLabel)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider
                            @if($role === 'admin') text-blue-700
                            @elseif($role === 'ketua_spmb') text-purple-700
                            @elseif($role === 'pic_spmb') text-teal-700
                            @elseif($role === 'keuangan') text-emerald-700
                            @else text-slate-700 @endif">{{ $roleLabel }}</span>
                    </div>
                    <p class="mt-2 text-xs leading-5 text-slate-600">
                        @if($role === 'admin')
                            Akses penuh tanpa terkecuali, Master Data & konfigurasi.
                        @elseif($role === 'operator')
                            Data pendaftar, verifikasi berkas, follow up & laporan.
                        @elseif($role === 'ketua_spmb')
                            Jadwal tes, nomor peserta, kelompok, cetak dokumen & kelulusan.
                        @elseif($role === 'pic_spmb')
                            Pengawas/penguji untuk input nilai seleksi peserta tes.
                        @elseif($role === 'keuangan')
                            Approval pembayaran formulir, daftar ulang (SPI/UKT) & rekap.
                        @endif
                    </p>
                </div>
                <p class="mt-3 text-xs font-semibold text-slate-500 pt-2 border-t border-slate-100">{{ $activeCounts->get($role, 0) }} akun aktif</p>
            </div>
        @endforeach
    </div>

    {{-- Form tambah --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ open: @js($errors->any() && ! old('_user_id')) }">
        <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Tambah Akun Petugas</h2>
                <p class="mt-1 text-sm text-slate-600">Satu akun dapat diberikan lebih dari 1 peran untuk membuka modul terkait.</p>
            </div>
            <button type="button" @click="open = ! open"
                    class="rounded-lg bg-polmind-blue px-5 py-3 text-sm font-semibold text-white transition hover:bg-polmind-blue-dark"
                    x-text="open ? 'Tutup Form' : '+ Tambah Akun'">+ Tambah Akun</button>
        </div>

        <form x-show="open" x-cloak action="{{ route('admin.users.store') }}" method="POST" class="mt-6 grid gap-5 border-t border-slate-200 pt-6 md:grid-cols-2">
            @csrf
            @include('admin.users.fields', ['user' => null])

            <div class="flex justify-end md:col-span-2">
                <button type="submit" class="rounded-lg bg-polmind-blue px-6 py-3 text-sm font-bold text-white transition hover:bg-polmind-blue-dark">
                    Simpan Akun
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar akun --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="relative overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs text-slate-400 [&_th]:px-5 [&_th]:py-3.5 [&_th]:font-medium">
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran & Akses Modul</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-zebra">
                    @foreach($users as $user)
                        @php($isSelf = $user->is($currentUser))
                        <tr>
                            <td class="px-5 py-3.5 text-slate-500">{{ $users->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $user->name }}
                                @if($isSelf)
                                    <span class="ml-1 text-xs font-medium text-slate-500">(Anda)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($user->roleCodes() as $code)
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                                            @if($code === 'admin') bg-blue-100 text-polmind-blue
                                            @elseif($code === 'ketua_spmb') bg-purple-100 text-purple-700
                                            @elseif($code === 'pic_spmb') bg-teal-100 text-teal-700
                                            @elseif($code === 'keuangan') bg-emerald-100 text-emerald-700
                                            @else bg-slate-100 text-slate-700 @endif">
                                            {{ \App\Models\User::ROLES[$code] ?? $code }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.activity-logs.index', ['user' => $user->id]) }}"
                                       class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-polmind-blue hover:text-polmind-blue">Log</a>
                                    <button type="button"
                                            onclick="document.getElementById('edit-user-{{ $user->id }}').classList.toggle('hidden')"
                                            class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-semibold text-polmind-blue">Edit</button>
                                    @unless($isSelf)
                                        <form action="{{ route('admin.users.toggle', $user) }}" method="POST"
                                              onsubmit="return confirm(@js(($user->is_active ? 'Nonaktifkan' : 'Aktifkan') . ' akun ' . $user->name . '?'))">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                        <tr id="edit-user-{{ $user->id }}" class="{{ (int) old('_user_id') === $user->id ? '' : 'hidden' }} bg-slate-50">
                            <td colspan="6" class="px-6 py-5">
                                <form action="{{ route('admin.users.update', $user) }}" method="POST" class="grid gap-5 md:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_user_id" value="{{ $user->id }}">
                                    @include('admin.users.fields', ['user' => $user])
                                    <div class="flex justify-end gap-3 md:col-span-2">
                                        <button type="button"
                                                onclick="document.getElementById('edit-user-{{ $user->id }}').classList.add('hidden')"
                                                class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Batal</button>
                                        <button type="submit" class="rounded-lg bg-polmind-blue px-5 py-3 text-sm font-semibold text-white">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-200 p-6">
            <x-pagination :paginator="$users" />
        </div>
    </div>
</div>
@endsection
