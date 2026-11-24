const { test, expect } = require('../lib/fixtures');
const { login, loginWith, logout } = require('./helpers');

test.describe('M01 Autentikasi & Manajemen Sesi', () => {
  test('TC001 Login admin dengan kredensial valid', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F01', featureName: 'LOGIN_ADMIN', requirement: 'REQ-AUTH-01',
      role: 'ADMIN', type: 'Positive', priority: 'Critical',
      objective: 'Memverifikasi admin_kopi berhasil login dan diarahkan ke dashboard admin',
      expected: 'Diarahkan ke URL /admin/dashboard dengan status terautentikasi',
    });

    await page.goto('/login');
    await evidence.snap('Halaman login sebelum diisi');

    await login(page, 'ADMIN');
    await expect(page).toHaveURL(/.*admin\/dashboard/);
    await expect(page.locator('body')).toContainText('admin');
    await evidence.snap('Dashboard Admin setelah berhasil login');
  });

  test('TC002 Login kasir dengan kredensial valid', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F01', featureName: 'LOGIN_KASIR', requirement: 'REQ-AUTH-02',
      role: 'KASIR', type: 'Positive', priority: 'Critical',
      objective: 'Memverifikasi kasir_lutfi berhasil login dan diarahkan ke dashboard kasir',
      expected: 'Diarahkan ke URL /kasir/dashboard',
    });

    await page.goto('/login');
    await login(page, 'KASIR');
    await expect(page).toHaveURL(/.*kasir\/dashboard/);
    await evidence.snap('Dashboard Kasir setelah berhasil login');
  });

  test('TC003 Login pemilik dengan kredensial valid', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F01', featureName: 'LOGIN_PEMILIK', requirement: 'REQ-AUTH-03',
      role: 'PEMILIK', type: 'Positive', priority: 'Critical',
      objective: 'Memverifikasi owner_kedai berhasil login dan diarahkan ke dashboard pemilik',
      expected: 'Diarahkan ke URL /pemilik/dashboard',
    });

    await page.goto('/login');
    await login(page, 'PEMILIK');
    await expect(page).toHaveURL(/.*pemilik\/dashboard/);
    await evidence.snap('Dashboard Pemilik setelah berhasil login');
  });

  test('TC004 Login dengan kredensial salah ditolak', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F01', featureName: 'LOGIN_INVALID', requirement: 'REQ-AUTH-04',
      role: 'PUBLIC', type: 'Negative', priority: 'High',
      objective: 'Memverifikasi upaya login dengan password salah ditolak dan memunculkan pesan error',
      expected: 'Tetap berada di halaman /login dan muncul pesan peringatan kredensial tidak sesuai',
    });

    await page.goto('/login');
    await loginWith(page, 'admin_kopi', 'kata_sandi_palsu');
    await expect(page).toHaveURL(/.*login/);
    await expect(page.locator('body')).toContainText('tidak sesuai');
    await evidence.snap('Tampilan error saat kredensial salah');
  });

  test('TC005 Login dengan field kosong dicegah oleh form validasi', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F01', featureName: 'LOGIN_EMPTY', requirement: 'REQ-AUTH-05',
      role: 'PUBLIC', type: 'Negative/Boundary', priority: 'Medium',
      objective: 'Memverifikasi form login tidak dapat disubmit saat field nama pengguna atau sandi kosong',
      expected: 'Form dicegah untuk submit (HTML5 validation attribute required)',
    });

    await page.goto('/login');
    const userInput = page.locator('input[name="nama_pengguna"]');
    await expect(userInput).toHaveAttribute('required', '');
    const passInput = page.locator('input[name="password"]');
    await expect(passInput).toHaveAttribute('required', '');
    await evidence.snap('Atribut required aktif pada form login');
  });

  test('TC006 Logout dari sistem mengembalikan pengguna ke login', async ({ page, tc, evidence }) => {
    tc({
      module: 'M01', feature: 'F02', featureName: 'LOGOUT', requirement: 'REQ-AUTH-06',
      role: 'ADMIN', type: 'Positive', priority: 'High',
      objective: 'Memverifikasi pengguna dapat keluar dari sistem dan sesi dibersihkan',
      expected: 'Dialihkan kembali ke halaman /login dengan notifikasi sukses keluar',
    });

    await page.goto('/login');
    await login(page, 'ADMIN');
    await evidence.snap('Pengguna aktif sebelum logout');
    await logout(page);
    await expect(page).toHaveURL(/.*login/);
    await evidence.snap('Halaman login setelah logout');
  });
});
