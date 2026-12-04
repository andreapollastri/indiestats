// One 1200×630 social card per page (docs/og/<slug>.png), from og-cards.json (written by build.php).
//
//   cd tools/docs-site && node og.mjs [--chrome=/path/to/chrome]
//
// A title in {braces} gets the teal marker. Run it after php build.php when a title changed.

import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';

const here = dirname(fileURLToPath(import.meta.url));
const root = join(here, '../..');
const cards = JSON.parse(await readFile(join(here, 'og-cards.json'), 'utf8'));
const chrome = process.argv.find(a => a.startsWith('--chrome='))?.slice(9);
const fonts = {
  geist: await readFile(join(here, 'assets/fonts/Geist.woff2')),
  mono: await readFile(join(here, 'assets/fonts/GeistMono.woff2')),
};
const font = f => `data:font/woff2;base64,${fonts[f].toString('base64')}`;
const logo = (await readFile(join(root, 'docs/favicon.svg'), 'utf8')).replace('fill="#0C1929"', 'fill="#e8f6f5"').replaceAll('#2DD4BF', '#0d9488');
const shot = `data:image/webp;base64,${(await readFile(join(root, 'docs/img/shots/site-1080.webp'))).toString('base64')}`;
const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

const html = card => `<!DOCTYPE html><html><head><style>
@font-face { font-family: Geist; src: url(${font('geist')}) format('woff2'); font-weight: 100 900; }
@font-face { font-family: GeistMono; src: url(${font('mono')}) format('woff2'); font-weight: 100 900; }
* { box-sizing: border-box; margin: 0; }
body { width: 1200px; height: 630px; overflow: hidden; background: #0c1929; color: #e8f6f5; font-family: Geist, sans-serif; position: relative; }
.grid { position: absolute; inset: 0; background-image: radial-gradient(rgb(94 234 212 / .16) 1.2px, transparent 1.6px); background-size: 26px 26px; -webkit-mask-image: linear-gradient(100deg, #000 30%, transparent 75%); }
.glow { position: absolute; width: 700px; height: 700px; right: -260px; top: -300px; background: radial-gradient(closest-side, rgb(45 212 191 / .3), transparent); }
.shot { position: absolute; right: -120px; top: 120px; width: 620px; border-radius: 16px; overflow: hidden; box-shadow: 0 30px 80px -20px rgb(0 0 0 / .8), 0 0 0 1px rgb(255 255 255 / .1); transform: rotate(-4deg); opacity: .92; }
.shot img { display: block; width: 100%; }
.text { position: absolute; left: 72px; top: 64px; width: 640px; }
.brand { display: flex; align-items: center; gap: 14px; font-size: 30px; font-weight: 700; letter-spacing: -0.03em; }
.brand svg { width: 52px; height: 52px; }
.kicker { margin-top: 70px; font: 500 20px GeistMono, monospace; color: #5eead4; letter-spacing: .02em; }
h1 { margin-top: 20px; font-size: ${card.title.length > 48 ? 58 : 70}px; line-height: 1.02; letter-spacing: -0.05em; font-weight: 750; }
h1 b { color: #0c1929; background: #5eead4; padding: 0 .12em; border-radius: .12em; -webkit-box-decoration-break: clone; box-decoration-break: clone; font-weight: 750; }
.url { position: absolute; left: 72px; bottom: 56px; font: 500 20px GeistMono, monospace; color: #7f939c; }
</style></head><body><div class="grid"></div><div class="glow"></div>
<div class="shot"><img src="${shot}"></div>
<div class="text"><div class="brand">${logo}<span>IndieStats</span></div>
<div class="kicker">${esc(card.kicker)}</div>
<h1>${esc(card.title).replace(/\{(.+?)\}/g, '<b>$1</b>')}</h1></div>
<div class="url">indiestats.web.ap.it${card.path === '/' ? '' : esc(card.path)}</div></body></html>`;

await mkdir(join(root, 'docs/og'), { recursive: true });
const browser = await chromium.launch(chrome ? { executablePath: chrome, args: ['--no-sandbox'] } : {});
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
for (const card of cards) {
  if (card.path === '/404.html') continue;
  await page.setContent(html(card), { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  await writeFile(join(root, 'docs/og', `${card.slug}.png`), await page.screenshot({ type: 'png' }));
  process.stdout.write(`${card.slug} `);
}
await browser.close();
console.log(`\n${cards.length - 1} cards → docs/og/`);
