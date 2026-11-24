const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('M03 Master Data Bahan Baku (Admin)', () => {
  test('TC010 Admin berhasil mendaftarkan bahan baku baru', async ({ page, tc, evidence }) => {
    tc({
      module: 'M03', feature: 'F04', featureName: 'CREATE_BAHAN', requirement: 'REQ-BAHAN-01',
      role: 'ADMIN', type: 'Positive', priority: 'High',
      objective: 'Admin dapat menambahkan data bahan baku baru dengan data valid',
      expected: 'Bahan baku baru berhasil disimpan dan muncul di tabel bahan baku',
    });

    await login(page, 'ADMIN');
    await page.goto('/bahan-baku/create');
    await evidence.snap('Form tambah bahan baku sebelum diisi');

    const uniqueName = `Bahan Uji ${Date.now()}`;
    await page.fill('input[name="nama_bahan_baku"]', uniqueName);
    await page.fill('input[name="stok"]', '500');
    await page.fill('input[name="satuan"]', 'ml');
    await page.fill('input[name="harga_satuan"]', '150');

    await evidence.snap('Form tambah bahan baku telah diisi');
    await page.locator('form[action*="bahan-baku"] button[type="submit"]').click();

    await expect(page).toHaveURL(/.*bahan-baku/);
    await expect(page.locator('body')).toContainText(uniqueName);
    await evidence.snap('Daftar bahan baku memuat data yang baru ditambahkan');
  });

  test('TC011 Input stok negatif ditolak oleh validasi form bahan baku', async ({ page, tc, evidence }) => {
    tc({
      module: 'M03', feature: 'F04', featureName: 'VALIDASI_STOK_NEGATIF', requirement: 'REQ-BAHAN-02',
      role: 'ADMIN', type: 'Negative/Boundary', priority: 'Medium',
      objective: 'Memverifikasi bahwa jumlah stok awal bahan baku tidak boleh negatif',
      expected: 'Input stok memiliki min="0" dan mencegah submit data bertanda minus',
    });

    await login(page, 'ADMIN');
    await page.goto('/bahan-baku/create');

    const stokInput = page.locator('input[name="stok"]');
    await expect(stokInput).toHaveAttribute('min', '0');
    await expect(stokInput).toHaveAttribute('required', '');

    await page.fill('input[name="nama_bahan_baku"]', 'Uji Stok Minus');
    await page.fill('input[name="stok"]', '-10');
    await page.fill('input[name="satuan"]', 'gram');

    await evidence.snap('Mencoba memasukkan stok bernilai negatif');
    const isInvalid = await stokInput.evaluate((el) => !el.checkValidity());
    expect(isInvalid).toBe(true);
  });
});
