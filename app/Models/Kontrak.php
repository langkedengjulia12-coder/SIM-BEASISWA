<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tabel t_kontrak (MoU / MoA). */
class Kontrak extends Model
{
    protected $table = 't_kontrak';
    protected $primaryKey = 'id_kontrak';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_kontrak', 'id_mitra', 'no_dokumen', 'judul', 'jenis_dokumen', 'tgl_mulai',
        'tgl_berakhir', 'nilai_komitmen', 'status', 'file_dokumen', 'id_pembuka', 'tgl_dibuka',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_berakhir' => 'date',
        'nilai_komitmen' => 'float',
        'tgl_dibuka' => 'date',
    ];

    public function mitra()
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    /** Admin WR4 yang membuka kerja sama. */
    public function pembuka()
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuka', 'id_pengguna');
    }

    public function pelaksanaan()
    {
        return $this->hasMany(Pelaksanaan::class, 'id_kontrak', 'id_kontrak');
    }

    public function komitmen()
    {
        return $this->hasMany(KomitmenDana::class, 'id_kontrak', 'id_kontrak');
    }

    public function scopeBerlaku($q)
    {
        return $q->whereIn('status', ['aktif', 'diperpanjang']);
    }

    /** Sisa hari sampai berakhir (negatif bila sudah lewat). */
    public function getSisaHariAttribute(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->tgl_berakhir->startOfDay(), false);
    }
}
