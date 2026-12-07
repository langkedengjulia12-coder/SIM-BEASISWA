<?php

namespace App\Http\Controllers;

use App\Models\Kontrak;
use App\Models\LogAktivitas;
use App\Models\Pelaksanaan;
use App\Models\Pengguna;
use App\Services\NotifikasiService;
use App\Support\Kode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * P-19 Kelola Pelaksanaan Kerja Sama (UC-19, ALGO-19) - SKPL Revisi B.
 * Admin WR4 membuka kerja sama (kontrak); Admin WR3 / Staf melaksanakannya ke tiap instansi mitra.
 * Admin WR4 hanya dapat melihat halaman ini.
 */
class PelaksanaanController extends Controller
{
    public function index(Request $request)
    {
        $q = Pelaksanaan::with('kontrak.mitra', 'pelaksana')->withCount('skema')->orderByDesc('id_pelaksanaan');
        if ($status = $request->input('status')) {
            $q->where('status', $status);
        }

        return view('pelaksanaan.index', [
            'pelaksanaan' => $q->get(),
            'kontrak' => Kontrak::with('mitra')->berlaku()->orderBy('id_kontrak')->get(),
            'kelola' => $request->user()->isStaf(),
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi field wajib dan tgl_selesai >= tgl_mulai
        $data = $request->validate([
            'id_kontrak' => ['required', 'exists:t_kontrak,id_kontrak'],
            'nama_program' => ['required', 'string', 'max:150'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'target_penerima' => ['required', 'integer', 'min:1', 'max:32000'],
            'alokasi_dana' => ['required', 'numeric', 'gt:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], ['tgl_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);

        $kontrak = Kontrak::findOrFail($data['id_kontrak']);

        // 2. Kontrak harus aktif / diperpanjang (dibuka Admin WR4)
        if (! in_array($kontrak->status, ['aktif', 'diperpanjang'], true)) {
            return back()->withInput()->with('error', 'Pelaksanaan hanya dapat dibuat dari kontrak yang berstatus aktif.');
        }

        // 3. Periode harus dalam masa berlaku kontrak
        if ($data['tgl_mulai'] < $kontrak->tgl_mulai->toDateString() || $data['tgl_selesai'] > $kontrak->tgl_berakhir->toDateString()) {
            return back()->withInput()->with('error', 'Periode pelaksanaan harus berada dalam masa berlaku kontrak.');
        }

        // 4. Alokasi tidak boleh melebihi sisa nilai kontrak
        $terpakai = (float) Pelaksanaan::where('id_kontrak', $kontrak->id_kontrak)->where('status', '!=', 'dibatalkan')->sum('alokasi_dana');
        if ($data['alokasi_dana'] > $kontrak->nilai_komitmen - $terpakai) {
            return back()->withInput()->with('error', 'Alokasi dana melebihi sisa nilai kontrak.');
        }

        // 5. Simpan (status direncanakan), catat log
        $p = DB::transaction(fn () => Pelaksanaan::create($data + [
            'id_pelaksanaan' => Kode::berikutnya('t_pelaksanaan', 'id_pelaksanaan', 'PL', 4),
            'id_pelaksana' => $request->user()->id_pengguna,
            'status' => 'direncanakan',
        ]));
        LogAktivitas::catat('tambah', 'pelaksanaan', "Pelaksanaan {$p->id_pelaksanaan} ({$p->nama_program}) pada kontrak {$kontrak->id_kontrak}");

        return back()->with('success', 'Pelaksanaan kerja sama berhasil disimpan.');
    }

    /** ALGO-19b: mulai pelaksanaan (status berjalan) + notifikasi UC-18 ke Admin WR4 dan PIC mitra. */
    public function mulai(Pelaksanaan $pelaksanaan, NotifikasiService $notif)
    {
        if ($pelaksanaan->status !== 'direncanakan') {
            return back()->with('error', 'Hanya pelaksanaan berstatus direncanakan yang dapat dimulai.');
        }
        $pelaksanaan->load('kontrak.mitra.pengguna');
        $kontrak = $pelaksanaan->kontrak;
        if (! in_array($kontrak->status, ['aktif', 'diperpanjang'], true)) {
            return back()->with('error', 'Pelaksanaan hanya dapat dibuat dari kontrak yang berstatus aktif.');
        }

        $pelaksanaan->update(['status' => 'berjalan']);

        $judul = "Pelaksanaan kerja sama {$pelaksanaan->id_pelaksanaan} dimulai";
        $isi = "Program \"{$pelaksanaan->nama_program}\" pada kontrak {$kontrak->no_dokumen} ({$kontrak->mitra->nama_mitra}) dimulai "
            .$pelaksanaan->tgl_mulai->format('d-m-Y').'. Target penerima: '.$pelaksanaan->target_penerima.', alokasi dana: '.Kode::rupiah($pelaksanaan->alokasi_dana).'.';
        $notif->kirimKeRole([Pengguna::ROLE_WR4], 'sistem', $judul, $isi);
        if ($kontrak->mitra->pengguna) {
            $notif->kirim($kontrak->mitra->pengguna, 'sistem', $judul, $isi);
        } else {
            $notif->kirimEmail($kontrak->mitra->email_pic, $judul, $isi);
        }

        LogAktivitas::catat('ubah', 'pelaksanaan', "Pelaksanaan {$pelaksanaan->id_pelaksanaan} dimulai");

        return back()->with('success', 'Pelaksanaan dimulai. Admin WR4 dan PIC mitra telah diberi tahu.');
    }

    /** ALGO-19c: tandai selesai. */
    public function selesai(Pelaksanaan $pelaksanaan)
    {
        if ($pelaksanaan->status !== 'berjalan') {
            return back()->with('error', 'Hanya pelaksanaan berstatus berjalan yang dapat diselesaikan.');
        }
        $pelaksanaan->update(['status' => 'selesai']);
        LogAktivitas::catat('ubah', 'pelaksanaan', "Pelaksanaan {$pelaksanaan->id_pelaksanaan} selesai");

        return back()->with('success', 'Pelaksanaan ditandai selesai.');
    }

    public function batalkan(Pelaksanaan $pelaksanaan)
    {
        if (! in_array($pelaksanaan->status, ['direncanakan', 'berjalan'], true)) {
            return back()->with('error', 'Pelaksanaan ini tidak dapat dibatalkan.');
        }
        if ($pelaksanaan->punyaPenerima()) {
            return back()->with('error', 'Pelaksanaan yang sudah memiliki penerima beasiswa tidak dapat dibatalkan.');
        }
        $pelaksanaan->update(['status' => 'dibatalkan']);
        LogAktivitas::catat('ubah', 'pelaksanaan', "Pelaksanaan {$pelaksanaan->id_pelaksanaan} dibatalkan");

        return back()->with('success', 'Pelaksanaan dibatalkan.');
    }
}
