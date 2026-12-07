<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel t_pelaksanaan: pelaksanaan kerja sama oleh Admin WR3 / Staf ke tiap instansi mitra (UC-19). */
class Pelaksanaan extends Model
{
    protected $table = 't_pelaksanaan';
    protected $primaryKey = 'id_pelaksanaan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    public const STATUS = ['direncanakan', 'berjalan', 'selesai', 'dibatalkan'];

    protected $fillable = [
        'id_pelaksanaan', 'id_kontrak', 'id_pelaksana', 'nama_program', 'tgl_mulai', 'tgl_selesai',
        'target_penerima', 'alokasi_dana', 'status', 'catatan',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
        'target_penerima' => 'integer',
        'alokasi_dana' => 'float',
    ];

    public function kontrak()
    {
        return $this->belongsTo(Kontrak::class, 'id_kontrak', 'id_kontrak');
    }

    public function pelaksana()
    {
        return $this->belongsTo(Pengguna::class, 'id_pelaksana', 'id_pengguna');
    }

    public function skema()
    {
        return $this->hasMany(SkemaBeasiswa::class, 'id_pelaksanaan', 'id_pelaksanaan');
    }

    /**
     * Sisa alokasi dana = alokasi_dana dikurangi kebutuhan dana skema lain pada pelaksanaan ini
     * (ALGO-05 langkah 3). $kecualiSkema: id skema yang sedang disunting agar tidak dihitung dua kali.
     */
    public function sisaAlokasi(?string $kecualiSkema = null): float
    {
        $terpakai = $this->skema()
            ->when($kecualiSkema, fn ($q) => $q->where('id_skema', '!=', $kecualiSkema))
            ->get()->sum(fn ($s) => $s->kebutuhan_dana);

        return $this->alokasi_dana - $terpakai;
    }

    public function punyaPenerima(): bool
    {
        return $this->skema()->whereHas('penerima')->exists();
    }
}
