@extends('layouts.app')
@section('title', 'Pelaksanaan Kerja Sama')
@section('page-title', 'Pelaksanaan Kerja Sama')
@section('page-subtitle', 'Admin WR3 / Staf melaksanakan kerja sama yang dibuka Admin WR4 ke tiap instansi mitra (P-19)')

@section('content')
@if ($kelola)
<details class="mb-6 rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->any()) open @endif>
    <summary class="cursor-pointer px-5 py-3 text-sm font-semibold text-red-700">+ Buat Pelaksanaan Kerja Sama</summary>
    <form method="POST" action="{{ route('pelaksanaan.store') }}" class="grid gap-4 border-t border-slate-100 p-5 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <x-select-field label="Kontrak (aktif, dibuka Admin WR4)" name="id_kontrak" required class="lg:col-span-2">
            <option value="">- pilih kontrak -</option>
            @foreach ($kontrak as $k)
                <option value="{{ $k->id_kontrak }}" @selected(old('id_kontrak') == $k->id_kontrak)>{{ $k->no_dokumen }} - {{ $k->mitra->nama_mitra }} (s.d. {{ $k->tgl_berakhir->format('d-m-Y') }})</option>
            @endforeach
        </x-select-field>
        <x-field label="Nama Program" name="nama_program" required />
        <x-field label="Tanggal Mulai" name="tgl_mulai" type="date" required />
        <x-field label="Tanggal Selesai" name="tgl_selesai" type="date" required />
        <x-field label="Target Penerima" name="target_penerima" type="number" min="1" required />
        <x-field label="Alokasi Dana (Rp)" name="alokasi_dana" type="number" min="1" step="1" required />
        <x-field label="Catatan" name="catatan" class="sm:col-span-2" />
        <div class="sm:col-span-2 lg:col-span-3"><button class="rounded-lg bg-red-700 px-5 py-2 text-sm font-semibold text-white hover:bg-red-800">Simpan (status direncanakan)</button></div>
    </form>
</details>
@else
<p class="mb-4 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">Anda masuk sebagai Admin WR4: halaman ini hanya untuk dilihat. Pelaksanaan dikelola oleh Admin WR3 / Staf Unit Beasiswa.</p>
@endif

<form method="GET" class="mb-4">
    <select name="status" onchange="this.form.submit()" class="rounded-lg border-slate-300 text-sm focus:border-red-600 focus:ring-red-600">
        <option value="">Semua status</option>
        @foreach (['direncanakan', 'berjalan', 'selesai', 'dibatalkan'] as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ ucfirst($s) }}</option>@endforeach
    </select>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50"><tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
            <th class="px-3 py-2">ID</th><th class="px-3 py-2">Program &amp; Instansi</th><th class="px-3 py-2">Periode</th><th class="px-3 py-2 text-right">Target / Alokasi</th><th class="px-3 py-2">Skema</th><th class="px-3 py-2">Penanggung Jawab</th><th class="px-3 py-2">Status</th>@if ($kelola)<th class="px-3 py-2">Aksi</th>@endif
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($pelaksanaan as $p)
            <tr>
                <td class="px-3 py-2 font-mono text-xs">{{ $p->id_pelaksanaan }}</td>
                <td class="px-3 py-2"><span class="font-medium">{{ $p->nama_program }}</span><br><span class="text-xs text-slate-500">{{ $p->kontrak->mitra->nama_mitra }} &middot; {{ $p->kontrak->no_dokumen }}</span></td>
                <td class="px-3 py-2">{{ $p->tgl_mulai->format('d-m-Y') }} s.d. {{ $p->tgl_selesai->format('d-m-Y') }}</td>
                <td class="px-3 py-2 text-right">{{ $p->target_penerima }} penerima<br><span class="text-xs text-slate-500">{{ \App\Support\Kode::rupiah($p->alokasi_dana) }}</span></td>
                <td class="px-3 py-2">{{ $p->skema_count }}</td>
                <td class="px-3 py-2">{{ $p->pelaksana->nama ?? '-' }}</td>
                <td class="px-3 py-2"><x-status-badge :s="$p->status" /></td>
                @if ($kelola)
                <td class="px-3 py-2">
                    <div class="flex flex-wrap gap-2">
                        @if ($p->status === 'direncanakan')
                            <form method="POST" action="{{ route('pelaksanaan.mulai', $p) }}">@csrf<button class="rounded-lg bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700">Mulai</button></form>
                        @endif
                        @if ($p->status === 'berjalan')
                            <form method="POST" action="{{ route('pelaksanaan.selesai', $p) }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">Selesai</button></form>
                        @endif
                        @if (in_array($p->status, ['direncanakan', 'berjalan']))
                            <form method="POST" action="{{ route('pelaksanaan.batalkan', $p) }}" onsubmit="return confirm('Batalkan pelaksanaan ini?')">@csrf<button class="rounded-lg border border-rose-300 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50">Batalkan</button></form>
                        @endif
                    </div>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="8" class="px-3 py-6 text-center text-slate-400">Belum ada pelaksanaan kerja sama.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
