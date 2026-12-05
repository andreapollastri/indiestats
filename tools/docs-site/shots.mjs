// The screenshots of the docs: IndieStats' real screens, from an installation seeded with the demo data.
//
//   php artisan migrate:fresh --seed --seeder=DemoDataSeeder
//   php artisan db:seed --class=DemoLiveTrafficSeeder     # just before: the real-time views show the last minutes
//   APP_URL=http://stats.example.com php artisan serve
//   cd tools/docs-site && npm install && node shots.mjs [--chrome=/path/to/chrome] [--server=127.0.0.1:8000] [--video] [name …]
//
// The browser opens http://stats.example.com and Chrome resolves it to --server, so the addresses on the screens
// (the tracking code, the callback of single sign-on, the base of the API) read like a real installation's.
//
// Each shot is a PNG of 1440×900 at 2× in .shots/ (not committed: media.mjs turns them into docs/img/shots/*.webp),
// and boxes.json keeps where the elements the clips point at are, as fractions of the picture.
// Nothing here saves anything: the shots can be taken again on the same data. Sign in as an administrator whose
// language is English. --video also records a site being explored (docs/media/explore.*; needs ffmpeg).

import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';

const here = dirname(fileURLToPath(import.meta.url));
const arg = (name, fallback) => process.argv.find((a) => a.startsWith(`--${name}=`))?.split('=').slice(1).join('=') ?? fallback;
const server = arg('server', '127.0.0.1:8000');
const base = arg('base', 'http://stats.example.com');
const chrome = arg('chrome');
const only = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const wanted = (name) => !only.length || only.includes(name);
const out = join(here, '.shots');
await mkdir(out, { recursive: true });

const boxesFile = join(here, 'boxes.json');
const boxes = JSON.parse(await readFile(boxesFile, 'utf8').catch(() => '{}'));

const resolve = `--host-resolver-rules=MAP ${new URL(base).hostname} ${server}`;
// Passkeys need a secure context: the demo address is plain HTTP, so Chrome is told to treat it as secure.
const secure = `--unsafely-treat-insecure-origin-as-secure=${base}`;
const browser = await chromium.launch({ ...(chrome ? { executablePath: chrome } : {}), args: ['--no-sandbox', resolve, secure] });

async function context(theme = 'light', viewport = { width: 1440, height: 900 }, scale = 2) {
    return browser.newContext({ viewport, deviceScaleFactor: scale, colorScheme: theme, reducedMotion: 'reduce', timezoneId: 'Europe/Rome', locale: 'en-GB', isMobile: viewport.width < 600, hasTouch: viewport.width < 600 });
}

async function signIn(page) {
    await page.goto(`${base}/login?local=1`);
    await page.fill('#email', arg('email', 'admin@users.test'));
    await page.fill('#password', arg('password', 'password'));
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('button[type=submit]')]);
    // The sections behind a password confirmation (security, single sign-on) ask once.
    await page.goto(`${base}/settings/security`);
    if (page.url().includes('confirm-password')) {
        await page.fill('#password', arg('password', 'password'));
        await Promise.all([page.waitForURL(/settings\/security/), page.click('button[type=submit]')]);
    }
}

async function settle(page) {
    await page.waitForLoadState('networkidle', { timeout: 8000 }).catch(() => undefined);
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(700);
}

/** Where an element is, as [x, y, width, height] fractions of the viewport. */
async function box(page, locator) {
    const b = await locator.first().boundingBox({ timeout: 2000 }).catch(() => null);
    const v = page.viewportSize();
    return b ? [b.x / v.width, b.y / v.height, b.width / v.width, b.height / v.height].map((n) => Math.round(n * 1000) / 1000) : null;
}

async function shot(page, name, marks = {}) {
    if (!wanted(name)) return;
    await settle(page);
    boxes[name] = {};
    for (const [key, locator] of Object.entries(marks)) boxes[name][key] = await box(page, locator);
    await page.screenshot({ path: join(out, `${name}.png`) });
    process.stdout.write(`${name} `);
}

const ctx = await context();
const page = await ctx.newPage();
await signIn(page);

// The demo's sites, by name: Northwind Coffee has the shop, its funnel and its campaigns.
await page.goto(`${base}/sites`, { waitUntil: 'networkidle' });
const siteLinks = await page.evaluate(() => Object.fromEntries([...document.querySelectorAll('a[href*="/sites/"]')].map((a) => [a.textContent.trim(), new URL(a.href).pathname])));
const siteOf = (name) => Object.entries(siteLinks).find(([text]) => text.startsWith(name))?.[1] ?? null;
const shop = siteOf('Northwind Coffee') ?? Object.values(siteLinks)[0];
const docs = siteOf('Trailhead Docs') ?? shop;
if (!shop) {
    console.log('No site here: seed the demo first (DemoDataSeeder).');
    process.exit(1);
}
// A base user, whose form shows the sites assigned to them: from the props of the users page.
await page.goto(`${base}/users`, { waitUntil: 'networkidle' });
const someone = await page.evaluate(() => {
    const props = JSON.parse(document.querySelector('script[data-page]')?.textContent ?? '{}').props ?? {};
    const user = (props.users?.data ?? []).find((u) => u.role === 'base') ?? props.users?.data?.[1];
    return user ? `/users/${user.id}/edit` : null;
});

const text = (p, t) => p.getByText(t, { exact: true });
const button = (p, name) => p.getByRole('button', { name });
const tab = (p, name) => p.getByRole('tab', { name });

/** name → [address, the elements the clips point at, { both themes }] */
const screens = {
    dashboard: ['/dashboard?range=30d', (p) => ({ visitors: text(p, 'Visitors'), online: text(p, 'Online now'), sites: p.locator('main a[href*="/sites/"]').first(), live: text(p, 'Right now, on every site') }), { themes: true }],
    site: [`${shop}?range=30d`, (p) => ({ period: button(p, 'Period'), export: button(p, /Export/), code: button(p, 'Tracking code'), filter: button(p, 'Filter'), tabs: p.getByRole('tablist'), kpis: text(p, 'Visitors').first(), chart: p.locator('.recharts-wrapper').first(), pages: text(p, 'Top pages'), sources: text(p, 'Top sources') }), { themes: true }],
    'site-realtime': [`${shop}?tab=realtime`, (p) => ({ active: text(p, 'Active visitors'), chart: p.locator('.recharts-wrapper').first(), latest: text(p, 'Latest pageviews') }), {}],
    'site-content': [`${docs}?tab=content&range=30d`, (p) => ({ pages: text(p, 'Pages'), titles: text(p, 'Page titles'), search: text(p, 'On-site searches') }), {}],
    'site-traffic': [`${shop}?tab=traffic&range=30d`, (p) => ({ sources: text(p, 'Sources'), outbound: text(p, 'Outbound links') }), {}],
    'site-utm': [`${shop}?tab=utm&range=3m`, (p) => ({ campaigns: text(p, 'UTM campaign') }), {}],
    'site-tech': [`${shop}?tab=tech&range=30d`, (p) => ({ browsers: text(p, 'Browsers'), devices: text(p, 'Devices') }), {}],
    'site-geo': [`${shop}?tab=geo&range=30d`, (p) => ({ map: p.locator('.jvm-container, svg').first(), countries: text(p, 'Countries') }), { themes: true }],
    'site-visitor': [`${shop}?tab=visitor&range=30d`, () => ({}), {}],
    'site-events': [`${shop}?tab=events&range=30d`, (p) => ({ goals: text(p, 'Goals'), add: button(p, /Add goal/), log: text(p, 'Event log') }), {}],
    'site-filtered': [`${shop}?range=3m&filter_utm_campaign=autumn-blend&filter_device=mobile`, (p) => ({ chips: p.getByRole('button', { name: /Remove filter/ }).first() }), {}],
    sites: ['/sites', (p) => ({ add: button(p, /Add site/) }), {}],
    users: ['/users', (p) => ({ add: p.getByText('Add user').first() }), {}],
    'user-form': [someone, (p) => ({ role: text(p, 'Role'), sites: text(p, 'Sites') }), {}],
    preferences: ['/settings/preferences', () => ({}), {}],
    account: ['/settings/account', () => ({}), {}],
    security: ['/settings/security', (p) => ({ app: text(p, 'Authenticator app'), passkeys: button(p, /Add a passkey/), email: text(p, 'Codes by email') }), {}],
    'api-tokens': ['/settings/api-tokens', (p) => ({ create: button(p, /New token/), usage: text(p, 'Using the API') }), { themes: true }],
    geoip: ['/settings/geoip', () => ({}), {}],
    sso: ['/settings/sso', (p) => ({ add: button(p, /Add a provider/) }), {}],
    audit: ['/audit-log', (p) => ({ export: p.getByText(/Export/).first() }), { themes: true }],
    updates: ['/updates', () => ({}), {}],
};

const dark = await context('dark');
const darkPage = await dark.newPage();
await signIn(darkPage);

for (const [name, [address, marks, { themes = false }]] of Object.entries(screens)) {
    if (!address) {
        if (wanted(name)) console.log(`\n${name}: skipped, this installation has no such record`);
        continue;
    }
    for (const [p, suffix] of themes ? [[page, ''], [darkPage, '-dark']] : [[page, '']]) {
        if (!wanted(name + suffix)) continue;
        await p.goto(`${base}${address}`, { waitUntil: 'networkidle' });
        await shot(p, name + suffix, suffix ? {} : marks(p));
    }
}

// The site at work, in the states the clips need: the period, the filters, the tracking code, a new site.
if (wanted('site-period')) {
    await page.goto(`${base}${shop}?range=30d`, { waitUntil: 'networkidle' });
    await button(page, 'Period').click();
    await page.waitForTimeout(400);
    await shot(page, 'site-period', { yesterday: page.getByRole('button', { name: 'Yesterday', exact: true }), months: page.getByRole('button', { name: 'Last 12 months', exact: true }), calendar: page.locator('[data-slot="calendar"]') });
    await page.keyboard.press('Escape');
}
if (wanted('site-filter-menu') || wanted('site-filter-values')) {
    await page.goto(`${base}${shop}?range=30d`, { waitUntil: 'networkidle' });
    await button(page, 'Filter').click();
    await page.waitForTimeout(400);
    await shot(page, 'site-filter-menu', { source: page.getByRole('option', { name: 'Source', exact: true }), country: page.getByRole('option', { name: 'Country', exact: true }) });
    await page.getByRole('option', { name: 'Source', exact: true }).click();
    await page.waitForTimeout(1200);
    await shot(page, 'site-filter-values', { first: page.getByRole('option').first() });
    await page.keyboard.press('Escape');
}
if (wanted('site-snippet')) {
    await page.goto(`${base}${shop}`, { waitUntil: 'networkidle' });
    await button(page, 'Tracking code').click();
    await page.waitForTimeout(500);
    await shot(page, 'site-snippet', { code: page.getByRole('dialog').locator('pre').first(), copy: page.getByRole('dialog').getByRole('button', { name: /Copy/ }).first() });
    await page.keyboard.press('Escape');
}
if (wanted('site-create')) {
    await page.goto(`${base}/sites`, { waitUntil: 'networkidle' });
    await button(page, /Add site/).first().click();
    await page.getByLabel('Name').fill('Harbour Bakery');
    await page.getByLabel(/Allowed domains/).fill('harbourbakery.example, shop.harbourbakery.example');
    await page.waitForTimeout(300);
    await shot(page, 'site-create', { name: page.getByLabel('Name'), domains: page.getByLabel(/Allowed domains/) });
    await page.keyboard.press('Escape');
}

// Single sign-on: a provider open, with the claim that chooses the role and its rules.
if (wanted('sso-provider')) {
    await page.goto(`${base}/settings/sso`, { waitUntil: 'networkidle' });
    await button(page, 'Actions').first().click();
    await page.getByRole('menuitem', { name: 'Edit', exact: true }).click();
    await page.waitForTimeout(600);
    await page.getByText('Claim that carries groups or roles').evaluate((el) => el.scrollIntoView({ block: 'start' }));
    await page.waitForTimeout(300);
    await shot(page, 'sso-provider', { claim: page.getByText('Claim that carries groups or roles'), rules: page.getByRole('button', { name: /Add a rule/ }) });
    await page.keyboard.press('Escape');
}

// ⌘K: go to a site, a tab or a page from anywhere.
if (wanted('search')) {
    await page.goto(`${base}/dashboard`, { waitUntil: 'networkidle' });
    await page.keyboard.press('Control+k');
    await page.waitForTimeout(300);
    await page.keyboard.type('northwind');
    await page.waitForTimeout(600);
    await shot(page, 'search');
    await page.keyboard.press('Escape');
}

// What people who are not signed in see, and a phone.
if (wanted('login')) {
    const visitor = await (await context()).newPage();
    await visitor.goto(`${base}/login`);
    await shot(visitor, 'login');
}
for (const [name, address] of [['mobile-dashboard', '/dashboard'], ['mobile-site', `${shop}?range=30d`]]) {
    if (!wanted(name)) continue;
    const phone = await (await context('light', { width: 390, height: 844 }, 3)).newPage();
    await signIn(phone);
    await phone.goto(`${base}${address}`, { waitUntil: 'networkidle' });
    await shot(phone, name);
}

await writeFile(boxesFile, `${JSON.stringify(boxes, null, 2)}\n`);
console.log('\nboxes.json written');

// A site explored, recorded: the frames come from the browser each time the page changes, ffmpeg joins them.
if (process.argv.includes('--video')) {
    const { spawnSync } = await import('node:child_process');
    const { mkdirSync, rmSync, writeFileSync } = await import('node:fs');
    const media = join(here, '../../docs/media');
    if (spawnSync('ffmpeg', ['-version']).status !== 0) {
        console.log('recording skipped: ffmpeg is not installed');
    } else {
        const video = await browser.newContext({ viewport: { width: 1280, height: 800 }, locale: 'en-GB', timezoneId: 'Europe/Rome' });
        // Headless Chrome draws no pointer: a small one follows the mouse, and rings when it clicks.
        await video.addInitScript(() => {
            addEventListener('DOMContentLoaded', () => {
                const pointer = document.createElement('div');
                pointer.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22"><path d="M5 3l14 8-6.2 1.6L9.8 19 5 3z" fill="#fff" stroke="#0c1929" stroke-width="1.4" stroke-linejoin="round"/></svg>';
                pointer.style.cssText = 'position:fixed;left:0;top:0;z-index:2147483647;pointer-events:none;transform:translate(-100px,-100px);transition:filter .15s;filter:drop-shadow(0 2px 3px rgb(0 0 0 / .35))';
                const ring = document.createElement('div');
                ring.style.cssText = 'position:fixed;left:0;top:0;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;border:2px solid #14b8a6;z-index:2147483646;pointer-events:none;opacity:0;transform:scale(.4)';
                document.documentElement.append(ring, pointer);
                addEventListener('mousemove', (e) => { pointer.style.transform = `translate(${e.clientX - 4}px,${e.clientY - 2}px)`; }, true);
                addEventListener('mousedown', (e) => {
                    ring.style.left = `${e.clientX}px`;
                    ring.style.top = `${e.clientY}px`;
                    ring.animate([{ opacity: 0.9, transform: 'scale(.4)' }, { opacity: 0, transform: 'scale(1.4)' }], { duration: 450, easing: 'ease-out' });
                }, true);
            });
        });
        const p = await video.newPage();
        await signIn(p);
        await p.goto(`${base}${shop}`, { waitUntil: 'networkidle' });
        await p.waitForTimeout(1500);
        const frames = [];
        const session = await video.newCDPSession(p);
        session.on('Page.screencastFrame', ({ data, metadata, sessionId }) => {
            frames.push({ data, at: metadata.timestamp });
            session.send('Page.screencastFrameAck', { sessionId }).catch(() => undefined);
        });
        await session.send('Page.startScreencast', { format: 'jpeg', quality: 90, everyNthFrame: 1 });
        const pointAt = async (locator) => {
            const b = await locator.first().boundingBox();
            if (b) await p.mouse.move(b.x + b.width / 2, b.y + b.height / 2, { steps: 18 });
            await p.waitForTimeout(250);
        };
        await p.waitForTimeout(1400);
        // The period: from the last 7 days to the last 30.
        await pointAt(button(p, 'Period'));
        await button(p, 'Period').click();
        await p.waitForTimeout(700);
        await pointAt(p.getByRole('button', { name: 'Last 30 days', exact: true }));
        await p.getByRole('button', { name: 'Last 30 days', exact: true }).click();
        await p.waitForLoadState('networkidle');
        await p.waitForTimeout(1800);
        // A filter: only the visits that came from one source.
        await pointAt(button(p, 'Filter'));
        await button(p, 'Filter').click();
        await p.waitForTimeout(600);
        await pointAt(p.getByRole('option', { name: 'Source', exact: true }));
        await p.getByRole('option', { name: 'Source', exact: true }).click();
        await p.waitForTimeout(1200);
        const value = p.getByRole('option').nth(1);
        await pointAt(value);
        await value.click();
        await p.waitForLoadState('networkidle');
        await p.waitForTimeout(2200);
        // The same visitors on the map, then right now.
        await pointAt(tab(p, 'Geography'));
        await tab(p, 'Geography').click();
        await p.waitForLoadState('networkidle');
        await p.waitForTimeout(2400);
        await pointAt(tab(p, 'Real time'));
        await tab(p, 'Real time').click();
        await p.waitForLoadState('networkidle');
        await p.waitForTimeout(2600);
        await session.send('Page.stopScreencast');
        const ended = Date.now() / 1000;
        const raw = join(media, 'raw');
        mkdirSync(raw, { recursive: true });
        const list = frames.map((frame, index) => {
            writeFileSync(join(raw, `${index}.jpg`), Buffer.from(frame.data, 'base64'));
            return `file '${index}.jpg'\nduration ${Math.max(0.02, (frames[index + 1]?.at ?? Math.max(ended, frame.at + 0.5)) - frame.at).toFixed(3)}`;
        });
        writeFileSync(join(raw, 'frames.txt'), `${list.join('\n')}\nfile '${frames.length - 1}.jpg'\n`);
        const encode = (...args) => spawnSync('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(raw, 'frames.txt'), '-vf', 'fps=30,format=yuv420p', '-an', ...args]);
        encode('-c:v', 'libvpx-vp9', '-b:v', '0', '-crf', '40', '-row-mt', '1', join(media, 'explore.webm'));
        encode('-c:v', 'libx264', '-crf', '28', '-preset', 'slow', '-movflags', '+faststart', join(media, 'explore.mp4'));
        writeFileSync(join(media, 'explore.jpg'), Buffer.from(frames[0].data, 'base64'));
        rmSync(raw, { recursive: true });
        console.log(`recording: ${frames.length} frames → docs/media/explore.*`);
    }
}

await browser.close();
