<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\KomposisiMenu;
use App\Models\LaporanPenjualan;
use App\Models\Menu;
use App\Models\MutasiBahanBaku;
use App\Models\Promo;
use App\Models\ShiftKasir;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiturLanjutanPosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $kasir;

    private User $pemilik;

    private BahanBaku $kopi;

    private Menu $espresso;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama_pengguna' => 'admin_adv',
            'password' => bcrypt('password123'),
            'peran' => 'admin',
        ]);

        $this->kasir = User::create([
            'nama_pengguna' => 'kasir_adv',
            'password' => bcrypt('password123'),
            'peran' => 'kasir',
        ]);

        $this->pemilik = User::create([
            'nama_pengguna' => 'pemilik_adv',
            'password' => bcrypt('password123'),
            'peran' => 'pemilik',
        ]);

        $this->kopi = BahanBaku::create([
            'nama_bahan_baku' => 'Biji Kopi Arabika',
            'stok' => 1000,
            'satuan' => 'gram',
            'harga_satuan' => 200,
            'stok_minimum' => 200,
        ]);

        $this->espresso = Menu::create([
            'nama_menu' => 'Espresso',
            'kategori' => 'Kopi',
            'harga_jual' => 20000,
            'is_aktif' => true,
        ]);

        KomposisiMenu::create([
            'menu_id' => $this->espresso->id,
            'bahan_baku_id' => $this->kopi->id,
            'jumlah_penggunaan' => 20,
        ]);
    }

    /**
     * M-01 & M-02 & M-05 & M-08: Transaksi dengan pembayaran tunai, kembalian, promo, catatan barista,
     * mutasi stok otomatis, snapshot HPP, sinkronisasi laporan otomatis, dan cetak struk.
     */
    public function test_kasir_transaksi_dengan_promo_kembalian_catatan_struk_dan_auto_sync_laporan(): void
    {
        Promo::create([
            'kode_promo' => 'NGOPI10',
            'nama_promo' => 'Diskon 10%',
            'tipe_potongan' => 'persen',
            'nilai' => 10,
            'minimal_belanja' => 20000,
            'berlaku_sampai' => now()->addDays(10)->toDateString(),
            'is_aktif' => true,
        ]);

        $response = $this->actingAs($this->kasir)->post(route('transaksi.store'), [
            'nama_pelanggan' => 'Budi Santoso',
            'metode_pembayaran' => 'tunai',
            'kode_promo' => 'NGOPI10',
            'uang_diterima' => 50000,
            'items' => [
                [
                    'menu_id' => $this->espresso->id,
                    'jumlah' => 2,
                    'catatan_item' => 'Less Sugar, Hot',
                ],
            ],
        ]);

        $response->assertRedirect(route('transaksi.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('last_transaksi_id');

        // Subtotal = 40.000, diskon 10% = 4.000, total bayar = 36.000, kembalian = 14.000
        $trx = TransaksiPenjualan::firstOrFail();
        $this->assertEquals('tunai', $trx->metode_pembayaran);
        $this->assertEquals(40000.0, (float) $trx->subtotal_kotor);
        $this->assertEquals(4000.0, (float) $trx->diskon_nominal);
        $this->assertEquals('NGOPI10', $trx->kode_promo);
        $this->assertEquals(36000.0, (float) $trx->total_bayar);
        $this->assertEquals(50000.0, (float) $trx->uang_diterima);
        $this->assertEquals(14000.0, (float) $trx->uang_kembalian);

        // Snapshot harga & HPP (20g * Rp 200 = Rp 4.000 per porsi) + catatan barista tersimpan
        $this->assertDatabaseHas('detail_transaksis', [
            'transaksi_penjualan_id' => $trx->id,
            'menu_id' => $this->espresso->id,
            'jumlah' => 2,
            'harga_satuan' => 20000.00,
            'hpp_satuan' => 4000.00,
            'catatan_item' => 'Less Sugar, Hot',
        ]);

        // Stok terpotong 40g dan tercatat di kartu mutasi
        $this->kopi->refresh();
        $this->assertEquals(960.0, (float) $this->kopi->stok);
        $this->assertDatabaseHas('mutasi_bahan_bakus', [
            'bahan_baku_id' => $this->kopi->id,
            'jenis_mutasi' => 'penjualan_pos',
            'jumlah_mutasi' => -40.00,
        ]);

        // Laporan bulanan tersinkronisasi otomatis (Omset 36.000, HPP 8.000, Laba 28.000)
        $laporan = LaporanPenjualan::where('tahun', now()->year)->where('bulan', now()->month)->first();
        $this->assertNotNull($laporan);
        $this->assertEquals(36000.0, (float) $laporan->total_pendapatan);
        $this->assertEquals(8000.0, (float) $laporan->total_pengeluaran);
        $this->assertEquals(28000.0, (float) $laporan->total_keuntungan);
        $this->assertFalse($laporan->status_tutup_buku);

        // Halaman cetak struk dapat dibuka dengan benar
        $strukRes = $this->actingAs($this->kasir)->get(route('transaksi.struk', $trx));
        $strukRes->assertStatus(200);
        $strukRes->assertSee($trx->nomor_transaksi);
        $strukRes->assertSee('Less Sugar, Hot');
    }

    /**
     * M-01: Tutup buku bulanan mengunci transaksi agar tidak bisa dihapus lagi oleh kasir.
     */
    public function test_tutup_buku_bulanan_mengunci_transaksi_periode_tersebut(): void
    {
        $this->actingAs($this->kasir)->post(route('transaksi.store'), [
            'nama_pelanggan' => 'Siti',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['menu_id' => $this->espresso->id, 'jumlah' => 1],
            ],
        ]);

        $trx = TransaksiPenjualan::firstOrFail();
        $this->assertNull($trx->laporan_penjualan_id);

        // Pemilik melakukan tutup buku bulan berjalan
        $rekapRes = $this->actingAs($this->pemilik)->post(route('laporan.rekap'), [
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'tutup_buku' => 1,
        ]);

        $rekapRes->assertRedirect(route('laporan.index'));
        $rekapRes->assertSessionHas('success');

        $trx->refresh();
        $this->assertNotNull($trx->laporan_penjualan_id);

        // Kasir mencoba menghapus transaksi yang sudah tutup buku -> ditolak
        $delRes = $this->actingAs($this->kasir)->delete(route('transaksi.destroy', $trx));
        $delRes->assertRedirect(route('transaksi.index'));
        $delRes->assertSessionHas('error');
        $this->assertDatabaseHas('transaksi_penjualans', ['id' => $trx->id]);
    }

    /**
     * M-02: Uang diterima tunai kurang dari total bayar ditolak.
     */
    public function test_pembayaran_tunai_kurang_ditolak(): void
    {
        $response = $this->actingAs($this->kasir)->post(route('transaksi.store'), [
            'nama_pelanggan' => 'Andi',
            'metode_pembayaran' => 'tunai',
            'uang_diterima' => 10000,
            'items' => [
                ['menu_id' => $this->espresso->id, 'jumlah' => 1],
            ],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('transaksi_penjualans', 0);
    }

    /**
     * M-03 (F-07): Pemilik dapat melihat daftar stok & kartu mutasi (read-only), sedangkan Kasir tetap 403.
     */
    public function test_pemilik_dapat_monitoring_stok_read_only_dan_kasir_tetap_ditolak(): void
    {
        $this->actingAs($this->pemilik)->get(route('bahan-baku.index'))->assertStatus(200);
        $this->actingAs($this->pemilik)->get(route('bahan-baku.mutasi', $this->kopi))->assertStatus(200);

        // Pemilik tetap tidak boleh restock / waste / hapus
        $this->actingAs($this->pemilik)->post(route('bahan-baku.restock', $this->kopi), ['jumlah' => 100])->assertStatus(403);
        $this->actingAs($this->pemilik)->post(route('bahan-baku.waste', $this->kopi), ['jumlah' => 10, 'keterangan' => 'Tumpah'])->assertStatus(403);

        // Kasir tetap ditolak 403 pada halaman stok bahan baku
        $this->actingAs($this->kasir)->get(route('bahan-baku.index'))->assertStatus(403);
        $this->actingAs($this->kasir)->get(route('bahan-baku.mutasi', $this->kopi))->assertStatus(403);
    }

    /**
     * M-04: Restock pembelian menghitung harga modal rata-rata tertimbang & pencatatan waste memotong stok.
     */
    public function test_admin_dapat_restock_dan_catat_waste_pada_kartu_mutasi(): void
    {
        // Stok awal: 1000g @ Rp 200 -> Restock 1000g @ Rp 300 -> Rata-rata menjadi 2000g @ Rp 250
        $resRestock = $this->actingAs($this->admin)->post(route('bahan-baku.restock', $this->kopi), [
            'jumlah' => 1000,
            'harga_satuan_beli' => 300,
            'keterangan' => 'Kiriman Roastery',
        ]);

        $resRestock->assertRedirect(route('bahan-baku.mutasi', $this->kopi));
        $this->kopi->refresh();
        $this->assertEquals(2000.0, (float) $this->kopi->stok);
        $this->assertEquals(250.0, (float) $this->kopi->harga_satuan);

        // Catat waste 100g (rugi = 100 * 250 = 25.000)
        $resWaste = $this->actingAs($this->admin)->post(route('bahan-baku.waste', $this->kopi), [
            'jumlah' => 100,
            'keterangan' => 'Kalibrasi grinder pagi',
        ]);

        $resWaste->assertRedirect(route('bahan-baku.mutasi', $this->kopi));
        $this->kopi->refresh();
        $this->assertEquals(1900.0, (float) $this->kopi->stok);

        $wasteLog = MutasiBahanBaku::where('jenis_mutasi', 'waste_rusak')->first();
        $this->assertNotNull($wasteLog);
        $this->assertEquals(-100.0, (float) $wasteLog->jumlah_mutasi);
        $this->assertEquals(25000.0, (float) $wasteLog->biaya_total);
    }

    /**
     * M-06: Export CSV & halaman cetak laporan PDF dapat diakses Pemilik & Admin, ditolak bagi Kasir.
     */
    public function test_export_csv_dan_cetak_laporan_dapat_diakses_pemilik(): void
    {
        LaporanPenjualan::create([
            'bulan' => 10,
            'tahun' => 2026,
            'total_pendapatan' => 100000,
            'total_pengeluaran' => 30000,
            'total_keuntungan' => 70000,
            'total_transaksi' => 4,
        ]);

        $csvRes = $this->actingAs($this->pemilik)->get(route('laporan.export-csv'));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));

        $cetakRes = $this->actingAs($this->pemilik)->get(route('laporan.cetak'));
        $cetakRes->assertStatus(200);
        $cetakRes->assertSee('Laporan Keuangan & Laba Rugi');

        $this->actingAs($this->kasir)->get(route('laporan.export-csv'))->assertStatus(403);
        $this->actingAs($this->kasir)->get(route('laporan.cetak'))->assertStatus(403);
    }

    /**
     * M-07: Kasir dapat membuka shift, transaksi tertaut otomatis, dan tutup shift menghitung selisih kas.
     */
    public function test_siklus_buka_dan_tutup_shift_kasir_dengan_rekonsiliasi_kas(): void
    {
        $this->actingAs($this->kasir)->post(route('shift-kasir.buka'), [
            'modal_kas_awal' => 200000,
            'catatan_shift' => 'Shift Pagi',
        ])->assertRedirect(route('shift-kasir.index'));

        $shift = ShiftKasir::firstOrFail();
        $this->assertEquals('aktif', $shift->status);

        // Lakukan 1 transaksi tunai 20.000 dan 1 transaksi QRIS 20.000
        $this->actingAs($this->kasir)->post(route('transaksi.store'), [
            'metode_pembayaran' => 'tunai',
            'items' => [['menu_id' => $this->espresso->id, 'jumlah' => 1]],
        ]);
        $this->actingAs($this->kasir)->post(route('transaksi.store'), [
            'metode_pembayaran' => 'qris',
            'items' => [['menu_id' => $this->espresso->id, 'jumlah' => 1]],
        ]);

        $shift->refresh();
        $this->assertEquals(20000.0, (float) $shift->total_tunai_sistem);
        $this->assertEquals(20000.0, (float) $shift->total_qris_sistem);

        // Tutup shift dengan uang fisik akhir 220.000 (modal 200.000 + tunai 20.000 -> selisih 0)
        $this->actingAs($this->kasir)->post(route('shift-kasir.tutup', $shift), [
            'uang_fisik_akhir' => 220000,
            'catatan_shift' => 'Kas cocok',
        ])->assertRedirect(route('shift-kasir.index'));

        $shift->refresh();
        $this->assertEquals('selesai', $shift->status);
        $this->assertEquals(0.0, (float) $shift->selisih_kas);
    }

    /**
     * M-08: Endpoint cek promo JSON dan manajemen CRUD promo khusus Admin.
     */
    public function test_admin_crud_promo_dan_validasi_cek_promo_kasir(): void
    {
        $this->actingAs($this->admin)->post(route('admin.promos.store'), [
            'kode_promo' => 'HEMAT5K',
            'nama_promo' => 'Potongan 5 Ribu',
            'tipe_potongan' => 'nominal',
            'nilai' => 5000,
            'minimal_belanja' => 25000,
            'is_aktif' => 1,
        ])->assertRedirect(route('admin.promos.index'));

        $this->assertDatabaseHas('promos', ['kode_promo' => 'HEMAT5K']);

        // Kasir tidak boleh membuka halaman manajemen promo admin
        $this->actingAs($this->kasir)->get(route('admin.promos.index'))->assertStatus(403);

        // Kasir dapat memeriksa validitas promo lewat endpoint JSON POS
        $cekRes = $this->actingAs($this->kasir)->getJson(route('promo.cek', [
            'kode' => 'HEMAT5K',
            'subtotal' => 30000,
        ]));
        $cekRes->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'kode_promo' => 'HEMAT5K',
                'diskon' => 5000,
            ]);
    }

    /**
     * M-04 (Role Kasir): Kasir dapat melaporkan bahan rusak/tumpah melalui /waste,
     * sementara Pemilik tetap 403 dan Kasir tetap 403 di /bahan-baku.
     */
    public function test_kasir_dapat_melapor_waste_melalui_halaman_khusus_waste(): void
    {
        $this->actingAs($this->kasir)->get(route('waste.index'))->assertStatus(200);

        $res = $this->actingAs($this->kasir)->post(route('waste.store'), [
            'bahan_baku_id' => $this->kopi->id,
            'jumlah' => 50,
            'keterangan' => 'Tumpah saat meracik minuman',
        ]);

        $res->assertRedirect(route('waste.index'));
        $res->assertSessionHas('success');

        $this->kopi->refresh();
        $this->assertEquals(950.0, (float) $this->kopi->stok);

        $this->assertDatabaseHas('mutasi_bahan_bakus', [
            'bahan_baku_id' => $this->kopi->id,
            'user_id' => $this->kasir->id,
            'jenis_mutasi' => 'waste_rusak',
            'jumlah_mutasi' => -50.00,
            'biaya_total' => 10000.00,
            'keterangan' => 'Tumpah saat meracik minuman',
        ]);

        // Pemilik tetap ditolak (read-only) pada rute /waste
        $this->actingAs($this->pemilik)->get(route('waste.index'))->assertStatus(403);
        $this->actingAs($this->pemilik)->post(route('waste.store'), [
            'bahan_baku_id' => $this->kopi->id,
            'jumlah' => 10,
            'keterangan' => 'Coba input pemilik',
        ])->assertStatus(403);
    }
}
