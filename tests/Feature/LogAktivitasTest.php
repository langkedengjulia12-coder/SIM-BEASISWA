<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Data;
use Tests\TestCase;

/** Halaman Log Aktivitas: siapa saja yang masuk ke sistem (jejak audit t_log_aktivitas). */
class LogAktivitasTest extends TestCase
{
    use Data;
    use RefreshDatabase;

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/log-aktivitas')->assertRedirect(route('login'));
    }

    public function test_hanya_admin_wr3_yang_boleh_membuka(): void
    {
        foreach ([$this->staf(), $this->wr4(), $this->mahasiswa('mhslog', '20241320991')->pengguna] as $akun) {
            $this->actingAs($akun)->get('/log-aktivitas')
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        }

        $this->actingAs($this->admin())->get('/log-aktivitas')->assertOk()->assertSee('Log Aktivitas Pengguna');
    }

    public function test_login_dan_logout_pengguna_terlihat_di_halaman_log(): void
    {
        $budi = $this->akun(Pengguna::ROLE_STAF, 'budi.log');

        $this->post('/login', ['username' => 'budi.log', 'password' => 'rahasia123'])->assertRedirect();
        $this->post('/logout');

        $res = $this->actingAs($this->admin())->get('/log-aktivitas');
        $res->assertOk()->assertSee('Budi.log')->assertSee('budi.log')->assertSee('Staf Unit Beasiswa');
        $this->assertSame(1, LogAktivitas::where('id_pengguna', $budi->id_pengguna)->where('aksi', 'login')->count());
        $this->assertSame(1, LogAktivitas::where('id_pengguna', $budi->id_pengguna)->where('aksi', 'logout')->count());
        $this->assertNotEmpty(LogAktivitas::where('aksi', 'login')->value('ip_address'));
    }

    public function test_login_gagal_dengan_username_tidak_dikenal_tetap_tercatat_dan_terlihat(): void
    {
        $this->post('/login', ['username' => 'penyusup.xyz', 'password' => 'salah-salah'])->assertSessionHasErrors('username');

        $this->actingAs($this->admin())->get('/log-aktivitas')
            ->assertOk()->assertSee('Username: penyusup.xyz')->assertSee('Tidak dikenal / tamu');
    }

    public function test_kartu_ringkasan_menghitung_hari_ini(): void
    {
        $a = $this->akun(Pengguna::ROLE_STAF, 'ringkas.a');
        $b = $this->akun(Pengguna::ROLE_STAF, 'ringkas.b');
        LogAktivitas::catat('login', 'autentikasi', 'Login berhasil', $a->id_pengguna);
        LogAktivitas::catat('login', 'autentikasi', 'Login berhasil', $a->id_pengguna);
        LogAktivitas::catat('login', 'autentikasi', 'Login berhasil', $b->id_pengguna);
        LogAktivitas::catat('login_gagal', 'autentikasi', 'Username: x');
        LogAktivitas::catat('akses_ditolak', 'autentikasi', 'GET pengguna', $b->id_pengguna);

        $res = $this->actingAs($this->admin())->get('/log-aktivitas');
        $res->assertOk();
        $res->assertViewHas('ringkas', fn ($r) => $r === ['login' => 3, 'pengguna' => 2, 'gagal' => 1, 'ditolak' => 1]);
    }

    public function test_filter_aksi_pencarian_dan_tanggal(): void
    {
        $sari = $this->akun(Pengguna::ROLE_STAF, 'sari.log');
        LogAktivitas::catat('login', 'autentikasi', 'DETAIL-LOGIN-SARI', $sari->id_pengguna);
        LogAktivitas::catat('ekspor', 'laporan', 'DETAIL-EKSPOR-SARI', $sari->id_pengguna);
        LogAktivitas::create([
            'id_pengguna' => $sari->id_pengguna, 'aksi' => 'login', 'modul' => 'autentikasi',
            'detail' => 'DETAIL-LAMA-2020', 'ip_address' => '10.0.0.9', 'waktu' => '2020-01-15 08:00:00',
        ]);
        $admin = $this->admin();

        // filter aksi
        $this->actingAs($admin)->get('/log-aktivitas?aksi=ekspor')
            ->assertOk()->assertSee('DETAIL-EKSPOR-SARI')->assertDontSee('DETAIL-LOGIN-SARI');

        // pencarian nama / username / IP
        $this->actingAs($admin)->get('/log-aktivitas?q=sari.log')->assertOk()->assertSee('DETAIL-LOGIN-SARI');
        $this->actingAs($admin)->get('/log-aktivitas?q=10.0.0.9')
            ->assertOk()->assertSee('DETAIL-LAMA-2020')->assertDontSee('DETAIL-LOGIN-SARI');

        // rentang tanggal
        $this->actingAs($admin)->get('/log-aktivitas?dari=2020-01-01&sampai=2020-01-31')
            ->assertOk()->assertSee('DETAIL-LAMA-2020')->assertDontSee('DETAIL-LOGIN-SARI');
        $this->actingAs($admin)->get('/log-aktivitas?dari=2021-01-01')
            ->assertOk()->assertDontSee('DETAIL-LAMA-2020')->assertSee('DETAIL-LOGIN-SARI');

        // validasi rentang tanggal terbalik
        $this->actingAs($admin)->get('/log-aktivitas?dari=2024-05-10&sampai=2024-05-01')
            ->assertSessionHasErrors(['sampai' => 'Tanggal sampai harus setelah tanggal dari.']);
    }

    public function test_daftar_dibagi_per_25_baris(): void
    {
        $akun = $this->akun(Pengguna::ROLE_STAF, 'banyak.log');
        for ($i = 1; $i <= 30; $i++) {
            LogAktivitas::catat('tambah', 'skema', sprintf('BARIS-%02d', $i), $akun->id_pengguna);
        }
        $admin = $this->admin();

        $this->actingAs($admin)->get('/log-aktivitas')->assertOk()->assertSee('BARIS-30')->assertDontSee('BARIS-01');
        $this->actingAs($admin)->get('/log-aktivitas?page=2')->assertOk()->assertSee('BARIS-01');
    }

    public function test_menu_log_hanya_tampil_untuk_admin_wr3(): void
    {
        $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk()->assertSee('Log Aktivitas');
        $this->actingAs($this->staf())->get('/beranda')->assertOk()->assertDontSee('Log Aktivitas');
    }
}
