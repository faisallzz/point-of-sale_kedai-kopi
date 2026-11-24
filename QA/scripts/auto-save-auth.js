#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { chromium } = require('@playwright/test');
const { BASE_URL, VIEWPORT, AUTH_DIR, credentials } = require('../lib/env');

const roles = ['admin', 'kasir', 'pemilik'];

(async () => {
  fs.mkdirSync(AUTH_DIR, { recursive: true });
  const browser = await chromium.launch({ headless: true });

  for (const role of roles) {
    console.log(`Mengautentikasi role: ${role}...`);
    const cred = credentials(role);
    const context = await browser.newContext({ viewport: VIEWPORT });
    const page = await context.newPage();

    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="nama_pengguna"]', cred.user);
    await page.fill('input[name="password"]', cred.pass);
    await page.click('button[type="submit"]');

    await page.waitForURL((url) => !url.pathname.includes('/login'), { timeout: 10000 });
    console.log(`  ✓ Login berhasil: diarahkan ke ${page.url()}`);

    const file = path.join(AUTH_DIR, `${role}.json`);
    await context.storageState({ path: file });
    console.log(`  ✓ State tersimpan: auth/${role}.json`);
    await context.close();
  }

  await browser.close();
  console.log('\nSemua sesi role berhasil disimpan!');
})().catch((err) => {
  console.error('Gagal menyimpan sesi:', err);
  process.exit(1);
});
