// Captură de verificare: pornește Chrome fără interfață, deschide o pagină a aplicației la lățime de telefon și salvează o imagine.
// Autor: Claude (asistent AI, Anthropic).
// Rulare, din acest folder: npm install, apoi: node proba.js [adresa]
const puppeteer = require('puppeteer-core');
const path = require('path');
(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
    userDataDir: path.join(__dirname, '.profil-chrome'),
    args: ['--no-first-run', '--no-default-browser-check'],
  });
  const page = await browser.newPage();
  await page.setViewport({ width: 390, height: 844, deviceScaleFactor: 1 });
  const resp = await page.goto(process.argv[2] || 'http://localhost/stream/', { waitUntil: 'networkidle0' });
  console.log('status', resp.status(), 'titlu:', await page.title());
  await page.screenshot({ path: path.join(__dirname, 'proba.png') });
  await browser.close();
})().catch((e) => { console.error('EROARE', e.message); process.exit(1); });
