const { credentials } = require('../lib/env');

async function login(page, role = 'ADMIN') {
  const cred = credentials(role);
  await page.goto('/login');
  await page.fill('input[name="nama_pengguna"]', cred.user);
  await page.fill('input[name="password"]', cred.pass);
  await page.click('button[type="submit"]');
  await page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 10000 });
}

async function loginWith(page, username, password) {
  await page.goto('/login');
  if (username !== undefined && username !== null) {
    await page.fill('input[name="nama_pengguna"]', username);
  }
  if (password !== undefined && password !== null) {
    await page.fill('input[name="password"]', password);
  }
  await page.click('button[type="submit"]');
}

async function logout(page) {
  const logoutBtn = page.locator('form[action*="logout"] button[type="submit"]');
  if (await logoutBtn.isVisible()) {
    await logoutBtn.click();
    await page.waitForURL((url) => url.pathname.includes('/login'), { timeout: 10000 });
  }
}

module.exports = { login, loginWith, logout };
