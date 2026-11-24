const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('M05 Laporan Finansial & Dashboard Pemilik', () => {
  test('TC014 Pemilik melihat ringkasan omzet dan laporan penjualan', async ({ page, tc, evidence }) => {
    tc({
      module: 'M05', feature: 'F06', featureName: 'VIEW_LAPORAN', requirement: 'REQ-LAP-01',
      role: 'PEMILIK', type: 'Positive', priority: 'High',
      objective: 'Pemilik dapat memantau total omzet, total pengeluaran modal, dan laba kotor kedai',
      expected: 'Halaman /laporan menampilkan ringkasan omzet finansial kedai',
    });

    await login(page, 'PEMILIK');
    await page.goto('/laporan');
    await evidence.snap('Halaman Laporan Finansial dan Omzet');

    await expect(page).toHaveURL(/.*laporan/);
    // Verifikasi kartu statistik metrik finansial
    await expect(page.locator('body')).toContainText('Total Omset');
    await expect(page.locator('body')).toContainText('Total Laba Kotor');
    await evidence.snap('Kartu metrik finansial tampil lengkap');
  });
});
