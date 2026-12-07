<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * SKPL Revisi B - tabel t_pelaksanaan (UC-19 Kelola Pelaksanaan Kerja Sama).
 * Admin WR4 membuka kerja sama (t_kontrak); Admin WR3 / Staf melaksanakannya ke tiap instansi mitra.
 * Urutan: berkas ini dijalankan setelah t_kontrak dan sebelum t_skema_beasiswa (urutan nama berkas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_pelaksanaan', function (Blueprint $t) {
            $t->char('id_pelaksanaan', 10)->primary();            // PL.yy.nnnn
            $t->char('id_kontrak', 10);
            $t->char('id_pelaksana', 11);                         // Admin WR3 / staf penanggung jawab
            $t->string('nama_program', 150);
            $t->date('tgl_mulai');
            $t->date('tgl_selesai');
            $t->unsignedSmallInteger('target_penerima');
            $t->decimal('alokasi_dana', 15, 2)->default(0);
            $t->string('status', 12)->default('direncanakan');    // direncanakan / berjalan / selesai / dibatalkan
            $t->string('catatan', 255)->nullable();

            $t->foreign('id_kontrak')->references('id_kontrak')->on('t_kontrak');
            $t->foreign('id_pelaksana')->references('id_pengguna')->on('t_pengguna');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_pelaksanaan');
    }
};
