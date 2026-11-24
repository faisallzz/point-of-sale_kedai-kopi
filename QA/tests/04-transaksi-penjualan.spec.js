const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('M04 Point of Sales (POS) & Transaksi Kasir', () => {
  test('TC012 Kasir mencatat transaksi penjualan hingga berhasil tersimpan', async ({ page, tc, evidence }) => {
    tc({
      module: 'M04', feature: 'F05', featureName: 'STORE_TRANSAKSI', requirement: 'REQ-POS-01',
      role: 'KASIR', type: 'Positive/Workflow', priority: 'Critical',
      objective: 'Kasir memilih menu kopi yang tersedia, mengisi nama pelanggan, dan memproses transaksi',
      expected: 'Transaksi berhasil disimpan dan diarahkan ke riwayat transaksi',
    });

    await login(page, 'KASIR');
    await page.goto('/transaksi/create');
    await evidence.snap('Halaman transaksi kasir sebelum memilih menu');

    // Klik salah satu kartu menu yang tersedia
    const menuCard = page.locator('div[role="button"]').first();
    await expect(menuCard).toBeVisible();
    await menuCard.click();

    // Isi nama pelanggan
    const namaPelanggan = `Pelanggan Test ${Date.now()}`;
    await page.fill('input[name="nama_pelanggan"]', namaPelanggan);
    await evidence.snap('Panel pesanan terisi dengan menu terpilih');

    // Submit form transaksi
    const submitBtn = page.locator('#btn-submit');
    await submitBtn.click();

    // Verifikasi dialihkan ke riwayat transaksi dan pesan sukses muncul
    await expect(page).toHaveURL(/.*transaksi/);
    await expect(page.locator('body')).toContainText(/berhasil dicatat|berhasil disimpan/i);
    await evidence.snap('Riwayat transaksi setelah penjualan sukses dicatat');
  });

  test('TC013 Simpan transaksi tanpa memilih menu dicegah oleh sistem', async ({ page, tc, evidence }) => {
    tc({
      module: 'M04', feature: 'F05', featureName: 'EMPTY_TRANSAKSI', requirement: 'REQ-POS-02',
      role: 'KASIR', type: 'Negative/Boundary', priority: 'High',
      objective: 'Memverifikasi bahwa tombol simpan dinonaktifkan atau form dicegah saat keranjang kosong',
      expected: 'Muncul pesan peringatan keranjang belanja masih kosong',
    });

    await login(page, 'KASIR');
    await page.goto('/transaksi/create');

    // Cek tampilan kondisi kosong (empty state)
    const emptyState = page.locator('#empty-state');
    await expect(emptyState).toBeVisible();
    await expect(emptyState).toContainText('Belum ada pesanan');

    await evidence.snap('Tampilan saat keranjang pesanan masih kosong');

    // Klik submit saat belum ada item
    const submitBtn = page.locator('#btn-submit');
    await submitBtn.click();

    // Tetap di halaman create karena divalidasi JS/backend
    await expect(page).toHaveURL(/.*transaksi\/create/);
    await evidence.snap('Mencegah checkout ketika pesanan kosong');
  });
});
