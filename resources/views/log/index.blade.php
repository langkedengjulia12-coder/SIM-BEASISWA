@extends('layouts.app')
@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas Pengguna')
@section('page-subtitle', 'Jejak audit: siapa yang masuk, kapan, dari IP mana, dan apa yang dilakukan (t_log_aktivitas)')

@section('content')
@php
    $warna = [
        'login' => 'bg-emerald-100 text-emerald-800',
        'logout' => 'bg-slate-100 text-slate-700',
        'login_gagal' => 'bg-red-100 text-red-800',
        'login_ditolak' => 'bg-red-100 text-red-800',
        'akses_ditolak' => 'bg-amber-100 text-amber-800',
    ];
@endphp

<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><div class="text-xs font-semibold uppercase text-slate-500">Login hari ini</div><div class="mt-1 text-2xl font-bold text-slate-800">{{ $ringkas['login'] }}</div></div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><div class="text-xs font-semibold uppercase text-slate-500">Pengguna berbeda hari ini</div><div class="mt-1 text-2xl font-bold text-slate-800">{{ $ringkas['pengguna'] }}</div></div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><div class="text-xs font-semibold uppercase text-slate-500">Login gagal / ditolak</div><div class="mt-1 text-2xl font-bold text-red-700">{{ $ringkas['gagal'] }}</div></div>
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><div class="text-xs font-semibold uppercase text-slate-500">Akses ditolak</div><div class="mt-1 text-2xl font-bold text-amber-700">{{ $ringkas['ditolak'] }}</div></div>
</div>

<form method="GET" action="{{ route('log.index') }}" class="mb-4 flex flex-wrap items-end gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama / username / IP / detail" class="w-64 rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600">
    <select name="aksi" class="rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600">
        <option value="">Semua aksi</option>
        @foreach ($daftarAksi as $a)<option value="{{ $a }}" @selected(request('aksi') == $a)>{{ $a }}</option>@endforeach
    </select>
    <select name="modul" class="rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600">
        <option value="">Semua modul</option>
        @foreach ($daftarModul as $m)<option value="{{ $m }}" @selected(request('modul') == $m)>{{ $m }}</option>@endforeach
    </select>
    <label class="text-xs text-slate-500">Dari <input type="date" name="dari" value="{{ request('dari') }}" class="rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600"></label>
    <label class="text-xs text-slate-500">Sampai <input type="date" name="sampai" value="{{ request('sampai') }}" class="rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600"></label>
    <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
    <a href="{{ route('log.index') }}" class="px-2 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
</form>
@error('sampai')<p class="mb-3 text-sm text-red-700">{{ $message }}</p>@enderror

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50"><tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
            <th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Pengguna</th><th class="px-3 py-2">Peran</th><th class="px-3 py-2">Aksi</th><th class="px-3 py-2">Modul</th><th class="px-3 py-2">Detail</th><th class="px-3 py-2">IP</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($daftar as $l)
            <tr>
                <td class="whitespace-nowrap px-3 py-2 text-xs text-slate-500">{{ $l->waktu?->format('d-m-Y H:i:s') }}</td>
                <td class="px-3 py-2">
                    @if ($l->pengguna)
                        {{ $l->pengguna->nama }}<br><span class="text-xs text-slate-500">{{ $l->pengguna->username }}</span>
                    @else
                        <span class="text-slate-400">Tidak dikenal / tamu</span>
                    @endif
                </td>
                <td class="px-3 py-2 text-xs">{{ $l->pengguna?->label_role ?? '-' }}</td>
                <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $warna[$l->aksi] ?? 'bg-sky-100 text-sky-800' }}">{{ $l->aksi }}</span></td>
                <td class="px-3 py-2 text-xs">{{ $l->modul }}</td>
                <td class="px-3 py-2 text-xs text-slate-600">{{ $l->detail ?? '-' }}</td>
                <td class="px-3 py-2 font-mono text-xs">{{ $l->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-3 py-6 text-center text-slate-400">Belum ada log yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $daftar->links() }}</div>
@endsection
