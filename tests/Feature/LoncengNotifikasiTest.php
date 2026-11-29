<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoncengNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_penjual_melihat_pesanan_baru_dan_stok_menipis(): void
    {
        $ani = User::where('email', 'ani@mise.test')->firstOrFail();
        $menu = Menu::where('lapak_id', $ani->lapak->id)->firstOrFail();
        $menu->update(['stok' => 2, 'tersedia' => true]);

        $this->actingAs($ani)->post(route('penjual.kasir.store'), [
            'items' => [$menu->id => 1], 'nama_pemesan' => 'Budi', 'metode' => 'tunai', 'uang_diterima' => 100000,
        ]);

        $this->actingAs($ani)->get(route('notifikasi'))->assertOk()
            ->assertSee('Pesanan baru #')
            ->assertSee('Budi menunggu dimasak')
            ->assertSee("Stok {$menu->nama} tinggal 1");

        // Lonceng ikut tampil di layout penjual.
        $this->actingAs($ani)->get(route('penjual.pesanan.index'))->assertOk()->assertSee('data-lonceng', false);
    }

    public function test_pengelola_melihat_lapak_yang_perlu_setup(): void
    {
        $pengelola = User::where('email', 'pengelola@mise.test')->firstOrFail();

        $this->actingAs($pengelola)->get(route('notifikasi'))->assertOk()->assertSee('perlu setup akun');
        $this->actingAs($pengelola)->get(route('pengelola.laporan'))->assertOk()->assertSee('data-lonceng', false);
    }

    public function test_tamu_tidak_bisa_membuka_notifikasi(): void
    {
        $this->get(route('notifikasi'))->assertRedirect();
    }
}
