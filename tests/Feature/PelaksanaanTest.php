<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Pelaksanaan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Data;
use Tests\TestCase;

/** P-19 / UC-19 Kelola Pelaksanaan Kerja Sama (SKPL Revisi B): WR4 membuka, WR3/Staf melaksanakan. */
class PelaksanaanTest extends TestCase
{
    use Data, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function data(array $o = []): array
    {
        return $o + [
            'nama_program' => 'Beasiswa Prestasi Instansi A', 'tgl_mulai' => now()->toDateString(),
            'tgl_selesai' => now()->addMonths(6)->toDateString(), 'target_penerima' => 5, 'alokasi_dana' => 40000000, 'catatan' => 'uji',
        ];
    }

    public function test_staf_membuat_pelaksanaan_dari_kontrak_yang_dibuka_wr4(): void
    {
        $staf = $this->staf();
        $k = $this->kontrakAktif($this->mitraTerverifikasi(), 300, 100000000);

        $this->actingAs($staf)->post('/pelaksanaan', $this->data(['id_kontrak' => $k->id_kontrak]))
            ->assertSessionHas('success', 'Pelaksanaan kerja sama berhasil disimpan.');

        $p = Pelaksanaan::first();
        $this->assertMatchesRegularExpression('/^PL\.\d{2}\.0001$/', $p->id_pelaksanaan);
        $this->assertSame('direncanakan', $p->status);
        $this->assertSame($staf->id_pengguna, $p->id_pelaksana);
        $this->assertSame(40000000.0, $p->alokasi_dana);
        $this->assertSame($this->wr4()->id_pengguna, $p->kontrak->id_pembuka);
    }

    public function test_validasi_kontrak_periode_dan_alokasi(): void
    {
        $staf = $this->staf();
        $k = $this->kontrakAktif($this->mitraTerverifikasi(), 100, 100000000);
        $dasar = $this->data(['id_kontrak' => $k->id_kontrak]);

        // tgl_selesai sebelum tgl_mulai
        $this->actingAs($staf)->post('/pelaksanaan', ['tgl_selesai' => now()->subDay()->toDateString()] + $dasar)
            ->assertSessionHasErrors(['tgl_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);

        // periode melewati masa berlaku kontrak (kontrak berakhir 100 hari lagi)
        $this->actingAs($staf)->post('/pelaksanaan', ['tgl_selesai' => now()->addDays(150)->toDateString()] + $dasar)
            ->assertSessionHas('error', 'Periode pelaksanaan harus berada dalam masa berlaku kontrak.');

        // kontrak draf tidak dapat dilaksanakan
        $kd = $this->kontrakAktif($this->mitraTerverifikasi('PT Draf'));
        $kd->update(['status' => 'draf']);
        $this->actingAs($staf)->post('/pelaksanaan', ['id_kontrak' => $kd->id_kontrak] + $dasar)
            ->assertSessionHas('error', 'Pelaksanaan hanya dapat dibuat dari kontrak yang berstatus aktif.');

        // alokasi: 70jt lalu 40jt (> sisa 30jt dari nilai kontrak 100jt)
        $dasar['tgl_selesai'] = now()->addDays(90)->toDateString();
        $this->actingAs($staf)->post('/pelaksanaan', ['alokasi_dana' => 70000000] + $dasar)->assertSessionHas('success');
        $this->actingAs($staf)->post('/pelaksanaan', ['alokasi_dana' => 40000000] + $dasar)
            ->assertSessionHas('error', 'Alokasi dana melebihi sisa nilai kontrak.');
        $this->actingAs($staf)->post('/pelaksanaan', ['alokasi_dana' => 30000000] + $dasar)->assertSessionHas('success');
        $this->assertSame(2, Pelaksanaan::count());

        // pelaksanaan yang dibatalkan membebaskan alokasi
        $pertama = Pelaksanaan::orderBy('id_pelaksanaan')->first();
        $this->actingAs($staf)->post("/pelaksanaan/{$pertama->id_pelaksanaan}/batalkan")->assertSessionHas('success');
        $this->actingAs($staf)->post('/pelaksanaan', ['alokasi_dana' => 60000000] + $dasar)->assertSessionHas('success');
    }

    public function test_mulai_selesai_batalkan_dan_notifikasi_ke_wr4_serta_pic(): void
    {
        $staf = $this->staf();
        $wr4 = $this->wr4();
        $mitra = $this->mitraTerverifikasi();
        $akunMitra = $this->akun(Pengguna::ROLE_MITRA, 'mitrapic');
        $mitra->update(['id_pengguna' => $akunMitra->id_pengguna]);
        $p = $this->pelaksanaan($this->kontrakAktif($mitra), ['status' => 'direncanakan']);

        $this->actingAs($staf)->post("/pelaksanaan/{$p->id_pelaksanaan}/selesai")->assertSessionHas('error');   // belum berjalan
        $this->actingAs($staf)->post("/pelaksanaan/{$p->id_pelaksanaan}/mulai")->assertSessionHas('success');
        $this->assertSame('berjalan', $p->fresh()->status);
        $this->assertSame(1, Notifikasi::where('id_pengguna', $wr4->id_pengguna)->where('judul', "Pelaksanaan kerja sama {$p->id_pelaksanaan} dimulai")->count());
        $this->assertSame(1, Notifikasi::where('id_pengguna', $akunMitra->id_pengguna)->count());
        $this->actingAs($staf)->post("/pelaksanaan/{$p->id_pelaksanaan}/mulai")->assertSessionHas('error');     // sudah berjalan

        $this->actingAs($staf)->post("/pelaksanaan/{$p->id_pelaksanaan}/selesai")->assertSessionHas('success');
        $this->assertSame('selesai', $p->fresh()->status);
        $this->actingAs($staf)->post("/pelaksanaan/{$p->id_pelaksanaan}/batalkan")->assertSessionHas('error');  // sudah selesai
    }

    public function test_pelaksanaan_dengan_penerima_tidak_dapat_dibatalkan(): void
    {
        $p = $this->pelaksanaan();
        $s = $this->skema(['id_pelaksanaan' => $p->id_pelaksanaan]);
        $m = $this->mahasiswa('mhsx', '20241320077');
        $pd = \App\Models\Pendaftaran::create(['id_pendaftaran' => 'PD.26.00001', 'npm' => $m->npm, 'id_skema' => $s->id_skema,
            'tgl_daftar' => now(), 'ipk_saat_daftar' => 3.8, 'status' => 'diterima']);
        \App\Models\Penerima::create(['id_penerima' => 'PN.26.00001', 'id_pendaftaran' => $pd->id_pendaftaran, 'id_skema' => $s->id_skema,
            'npm' => $m->npm, 'no_sk' => 'SK', 'tgl_penetapan' => now()->toDateString()]);

        $this->actingAs($this->staf())->post("/pelaksanaan/{$p->id_pelaksanaan}/batalkan")
            ->assertSessionHas('error', 'Pelaksanaan yang sudah memiliki penerima beasiswa tidak dapat dibatalkan.');
        $this->assertSame('berjalan', $p->fresh()->status);
    }

    public function test_admin_wr4_hanya_dapat_melihat_pelaksanaan(): void
    {
        $wr4 = $this->wr4();
        $k = $this->kontrakAktif($this->mitraTerverifikasi());
        $p = $this->pelaksanaan($k, ['status' => 'direncanakan', 'nama_program' => 'Program Terlihat WR4']);

        $this->actingAs($wr4)->get('/pelaksanaan')->assertOk()->assertSee('Program Terlihat WR4')->assertDontSee('Buat Pelaksanaan Kerja Sama');
        $this->actingAs($wr4)->post('/pelaksanaan', $this->data(['id_kontrak' => $k->id_kontrak]))->assertRedirect(route('dashboard'));
        $this->actingAs($wr4)->post("/pelaksanaan/{$p->id_pelaksanaan}/mulai")->assertRedirect(route('dashboard'));
        $this->assertSame('direncanakan', $p->fresh()->status);
        $this->assertSame(1, Pelaksanaan::count());
    }

    public function test_sisa_alokasi_menghitung_kebutuhan_dana_skema(): void
    {
        $p = $this->pelaksanaan(null, ['alokasi_dana' => 10000000]);
        $s = $this->skema(['id_pelaksanaan' => $p->id_pelaksanaan, 'kuota' => 2, 'nominal_per_penerima' => 1000000]);   // 2 x 1jt x 2 termin
        $this->assertSame(6000000.0, $p->fresh()->sisaAlokasi());
        $this->assertSame(10000000.0, $p->fresh()->sisaAlokasi($s->id_skema));   // skema yang sama dikecualikan saat disunting
    }
}
