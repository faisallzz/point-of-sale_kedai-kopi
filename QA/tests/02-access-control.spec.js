const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('M02 Matriks Otorisasi & Hak Akses (Access Control)', () => {
  test('TC007 Pengunjung tanpa sesi dialihkan saat membuka halaman internal', async ({ page, tc, evidence }) => {
    tc({
      module: 'M02', feature: 'F03', featureName: 'GUEST_PROTECTION', requirement: 'REQ-SEC-01',
      role: 'PUBLIC', type: 'Access Control', priority: 'Critical',
      objective: 'Memastikan pengguna yang belum login tidak dapat mengakses /admin/dashboard',
      expected: 'Dialihkan secara otomatis ke halaman /login',
    });

    await page.goto('/admin/dashboard');
    await expect(page).toHaveURL(/.*login/);
    await evidence.snap('Redirect ke login saat tamu mengakses rute internal');
  });

  test('TC008 Kasir dibatasi dari mengakses master bahan baku', async ({ page, tc, evidence }) => {
    tc({
      module: 'M02', feature: 'F03', featureName: 'ROLE_GUARD_KASIR', requirement: 'REQ-SEC-02',
      role: 'KASIR', type: 'Access Control', priority: 'Critical',
      objective: 'Memastikan role Kasir ditolak saat mencoba membuka halaman /bahan-baku',
      expected: 'Muncul kode HTTP 403 atau pesan Akses Ditolak',
    });

    await login(page, 'KASIR');
    const resp = await page.goto('/bahan-baku');
    await evidence.snap('Tampilan saat kasir mencoba membuka master bahan baku');
    expect(resp.status()).toBe(403);
    await expect(page.locator('body')).toContainText('Akses Ditolak');
  });

  test('TC009 Pemilik dibatasi dari mengakses form transaksi kasir', async ({ page, tc, evidence }) => {
    tc({
      module: 'M02', feature: 'F03', featureName: 'ROLE_GUARD_PEMILIK', requirement: 'REQ-SEC-03',
      role: 'PEMILIK', type: 'Access Control', priority: 'High',
      objective: 'Memastikan role Pemilik ditolak saat mencoba membuka /transaksi/create',
      expected: 'Muncul status HTTP 403 Akses Ditolak',
    });

    await login(page, 'PEMILIK');
    const resp = await page.goto('/transaksi/create');
    await evidence.snap('Tampilan saat pemilik mencoba membuka form transaksi');
    expect(resp.status()).toBe(403);
    await expect(page.locator('body')).toContainText('Akses Ditolak');
  });
});
