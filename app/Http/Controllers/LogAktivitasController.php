<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;

/** Log Aktivitas Pengguna (jejak audit t_log_aktivitas) - khusus Admin WR3. */
class LogAktivitasController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'aksi' => ['nullable', 'string', 'max:30'],
            'modul' => ['nullable', 'string', 'max:30'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal sampai harus setelah tanggal dari.',
        ]);

        $q = LogAktivitas::with('pengguna')->orderByDesc('waktu')->orderByDesc('id_log');

        if (! empty($f['q'])) {
            $cari = $f['q'];
            $q->where(fn ($w) => $w
                ->where('detail', 'like', "%{$cari}%")
                ->orWhere('ip_address', 'like', "%{$cari}%")
                ->orWhereHas('pengguna', fn ($p) => $p->where('nama', 'like', "%{$cari}%")->orWhere('username', 'like', "%{$cari}%")));
        }
        if (! empty($f['aksi'])) {
            $q->where('aksi', $f['aksi']);
        }
        if (! empty($f['modul'])) {
            $q->where('modul', $f['modul']);
        }
        if (! empty($f['dari'])) {
            $q->whereDate('waktu', '>=', $f['dari']);
        }
        if (! empty($f['sampai'])) {
            $q->whereDate('waktu', '<=', $f['sampai']);
        }

        $hariIni = LogAktivitas::whereDate('waktu', now()->toDateString());

        return view('log.index', [
            'daftar' => $q->paginate(25)->withQueryString(),
            'daftarAksi' => LogAktivitas::query()->distinct()->orderBy('aksi')->pluck('aksi'),
            'daftarModul' => LogAktivitas::query()->distinct()->orderBy('modul')->pluck('modul'),
            'ringkas' => [
                'login' => (clone $hariIni)->where('aksi', 'login')->count(),
                'pengguna' => (clone $hariIni)->where('aksi', 'login')->whereNotNull('id_pengguna')->distinct()->count('id_pengguna'),
                'gagal' => (clone $hariIni)->whereIn('aksi', ['login_gagal', 'login_ditolak'])->count(),
                'ditolak' => (clone $hariIni)->where('aksi', 'akses_ditolak')->count(),
            ],
        ]);
    }
}
