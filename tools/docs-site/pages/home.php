<?php

$faq = [
    ['Is IndieStats free?', 'Yes. IndieStats is open source under the MIT license. Install it on as many servers as you like and measure as many sites and pageviews as they can hold: no price per site, no price per pageview, no plan to outgrow. You pay your server.'],
    ['Does it use cookies?', 'No. Each browser keeps a random ID in <code>localStorage</code>, one per site, and a random ID per tab in <code>sessionStorage</code> — nothing that names a person, and nothing shared with anyone else. IP addresses are kept only to find the country and the network, and are deleted with the pageviews. <a href="/docs/what-is-collected/">Every field</a> is documented; what your privacy notice says is still yours to get right.'],
    ['What do I need to run it?', 'A server with PHP 8.6 (8.4 or newer) and Composer, a database Laravel supports (SQLite is fine to start; MySQL, MariaDB or PostgreSQL for busy sites), a queue worker for the exports and a cron entry for the scheduler. Node is needed only to change the interface: the built files are part of every release. <a href="https://cipi.sh/">Cipi</a> sets a server up with one command.'],
    ['Which sites can I measure?', 'Any page that can load a script: static sites, WordPress, Laravel and other frameworks, single-page apps, documentation, shops. Each site lists the domains allowed to send data, so nobody else can fill your statistics.'],
    ['I run version 1. What happens to my data?', 'It stays where it is, and so does the tracking code on your sites. An installation of 1.0.0 or newer updates itself to 2.0.0 — the update adds tables for API tokens, single sign-on and passkeys, and nothing else changes in the database. The <a href="/docs/upgrading/">upgrade guide</a> says what is new and what to check.'],
    ['Can my team sign in with their company accounts?', 'Yes: any OpenID Connect provider — Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel and others. Accounts can be created at the first sign-in, limited to your email domains, with roles read from groups. Or keep passwords, with a second factor: a passkey, an authenticator app or codes by email.'],
    ['Can I get the numbers out?', 'As an Excel file for any period and filters, in your language; and through a REST API described with OpenAPI, with tokens that can only do what you allow them.'],
];

return [
    'path' => '/',
    'title' => 'IndieStats — Web analytics you host yourself',
    'seo_title' => 'IndieStats — Privacy-friendly, self-hosted web analytics for Laravel',
    'description' => 'IndieStats is open-source, self-hosted web analytics built with Laravel: many sites, real time, 21 filters, events and goals, Excel exports, single sign-on and a REST API — no cookies, no third parties.',
    'layout' => 'home',
    'og' => ['title' => 'Know your visitors. {Not who they are.}', 'kicker' => 'Web analytics you host yourself'],
    'faq' => $faq,
    'body' => function () use ($faq) { ?>

<section class="hero">
  <div class="wrap hero-in">
    <a class="pill" href="/docs/changelog/"><b>v<?= e(VERSION) ?></b><span>A new interface, single sign-on and a REST API</span><?= icon('arrow') ?></a>
    <h1>Know your visitors.<span class="line2"><span class="mark draw">Not who they are.</span></span></h1>
    <p class="lede">IndieStats is <strong>web analytics you host yourself</strong>: every site you run in one place, pageviews and sources, campaigns and countries, <strong>events and goals</strong>, in real time and over any period. No cookies, no third parties — a Laravel app on your server, open source, yours.</p>
    <div class="hero-cta">
      <a class="btn btn-primary" href="/docs/installation/">Install IndieStats <?= icon('arrow') ?></a>
      <a class="btn btn-ghost" href="#tour" data-play-clips="tour"><?= icon('play') ?> Watch it work</a>
    </div>
    <div class="install-wrap">
      <?= install(INSTALL, 'install-hero') ?>
      <div class="install-note hand" aria-hidden="true">then paste one line on your pages<?= scribble(3) ?></div>
    </div>
    <p class="tagline">Add a site. <strong>Paste the snippet. Read the numbers.</strong></p>
  </div>

  <div class="wrap">
    <div class="showcase reveal">
      <?= str_replace('<div class="clips" data-clips>', '<div class="clips" data-clips id="tour">', clips(['glance', 'site', 'narrow', 'live', 'setup', 'team', 'access'])) ?>
      <div class="annot annot-l" aria-hidden="true">real screens, in motion<?= scribble(2) ?></div>
    </div>
    <div class="agents">
      Measures
      <ul><li>static sites</li><li>WordPress</li><li>Laravel</li><li>single-page apps</li><li>docs</li><li>shops</li><li>any page with a script tag</li></ul>
    </div>
  </div>
</section>


<section class="section section-alt">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Why</span>
      <h2>Your visitors are your business,<br>not somebody else’s.</h2>
      <p>Hosted analytics send every visit to a third party, and the free ones pay for themselves with what they learn. IndieStats is a Laravel app like yours: it runs next to your sites, keeps every pageview in your database, and answers the questions you actually ask — in two clicks.</p>
    </div>
    <div class="trio">
      <div class="card reveal">
        <div class="was">“who else sees my visitors?”</div>
        <h3>Nobody else</h3>
        <p>No cookies and no third parties: a random ID per browser, and IP addresses kept only to find the country, deleted with the pageviews.</p>
      </div>
      <div class="card reveal">
        <div class="was">“can I see all my sites together?”</div>
        <h3>Every site, one place</h3>
        <p>As many sites as you run, each with its own domains and code, side by side on one dashboard. No price per site or per pageview.</p>
      </div>
      <div class="card reveal">
        <div class="was">“did the campaign work on phones?”</div>
        <h3>Answers in two clicks</h3>
        <p>Pick the period, add a filter: every figure, chart and table follows, and every number is set against the period before.</p>
      </div>
    </div>
  </div>
</section>

<?= mk_videos(['Watch', 'IndieStats, <span class="mark">in a minute</span>', 'A hand-drawn explainer, then the real panel at work. Pick one, sound on.'], ['what-is-indiestats', 'demo-panel']) ?>

<section class="section">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">01 — Analytics</span>
        <h2>One site, nine ways to look at it</h2>
        <p>The Summary puts six figures against the period before, a chart day by day, the top pages and sources. Then a tab for each question: what was read, where people came from, which campaign brought them, on what device, from which country, and what they did.</p>
        <ul class="ticks">
          <li><strong>Periods</strong> — today and yesterday hour by hour, up to a year, or any two days</li>
          <li><strong>Your time zone</strong> — “today” starts at your midnight, not the server’s</li>
          <li><strong>Tables on the server</strong> — sorted, searched and paginated, quick on millions of rows</li>
          <li><strong>⌘K</strong> — any site or page, from anywhere</li>
        </ul>
        <a class="more" href="/docs/statistics/">Reading the statistics <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <div class="frame" data-video><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span><?= e(shot_url('site')) ?></span></div><video autoplay loop muted playsinline preload="metadata" poster="<?= media('/media/explore.jpg') ?>" width="1280" height="800" aria-label="A recording of a site in IndieStats: the period goes from 7 to 30 days, a filter on one source is added, then the Geography and Real time tabs open"><source src="<?= media('/media/explore.webm') ?>" type="video/webm"><source src="<?= media('/media/explore.mp4') ?>" type="video/mp4"></video><button type="button" class="video-toggle" aria-label="Pause the video"><?= icon('pause', 'pause').icon('play', 'play') ?><span class="label">Pause</span></button></div>
        <div class="media-note" style="left:-30px;bottom:-70px" aria-hidden="true">recorded, not drawn<?= scribble(1) ?></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature flip">
      <div class="feature-text reveal">
        <span class="eyebrow">02 — Filters</span>
        <h2>Twenty-one filters, and everything follows</h2>
        <p>Page, source, campaign, event, device, browser, language, country, network, a single visitor: pick a filter, choose among the values found in your data, and every tab, chart, real-time count and export narrows to it. A click on a row of any table filters by it too.</p>
        <ul class="ticks">
          <li>Filters stack, and stay in the address — bookmark a view, send it</li>
          <li>Visitors who sent an event: the funnel behind a goal</li>
          <li>Humans and crawlers told apart</li>
        </ul>
        <a class="more" href="/docs/filters/">Every filter <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('site-filtered', 'A site filtered by one campaign and by mobile devices: the figures, the chart and the tables follow', ['bare' => true]) ?>
        <div class="media-note" style="left:-30px;bottom:-70px" aria-hidden="true">one campaign, phones only<?= scribble(1) ?></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">03 — Events and goals</span>
        <h2>What people do, not only what they read</h2>
        <p>One line from any page sends an event, with up to twenty properties. A goal follows an event and counts its conversions and the visitors who reached it — for any period, with any filter.</p>
        <ul class="ticks">
          <li>Add to cart, checkout, purchase: a funnel in three goals</li>
          <li>An event log with every occurrence and its properties</li>
          <li>Outbound clicks and on-site searches, without a line of code</li>
        </ul>
        <a class="more" href="/docs/events-goals/">Events and goals <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= term([
            ['c' => "indiestats.track('purchase', {"],
            ['o' => [["    plan: ", 'dim'], ["'pro'", 'lime'], [',', 'dim']], 'd' => 120],
            ['o' => [["    price: ", 'dim'], ['29.99', 'key'], [',', 'dim']], 'd' => 120],
            ['o' => [["    currency: ", 'dim'], ["'EUR'", 'lime'], [',', 'dim']], 'd' => 120],
            ['o' => [['});', 'dim']], 'd' => 120],
            ['wait' => 500],
            ['o' => [['POST ', 'dim'], ['/collect/event', 'key'], ['  200 ', 'ok'], ['{"ok": true}', 'dim']], 'd' => 600],
            ['o' => [['Goal ', 'dim'], ['Purchases', 'key'], [' · 214 conversions · 202 visitors in 30 days', 'dim']], 'd' => 700],
        ], ['title' => 'your page — the browser console', 'prompt' => '>']) ?>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt" id="screens">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">04 — The interface</span>
      <h2>A new interface, light and dark, on a phone too</h2>
      <p>Version 2 is written again on <a href="https://ui.shadcn.com/">shadcn/ui</a>, in five languages, with <kbd>⌘K</kbd> to jump anywhere and every date in your time zone.</p>
    </div>
    <?php $tour = [
        ['dashboard', 'Dashboard', 'Every site: the figures of the period, who is online, a trend per site, the latest pageviews.'],
        ['site', 'A site', 'Six figures against the period before, a chart day by day, the top pages and sources.'],
        ['site-content', 'Content', 'Pages, titles and on-site searches, with bars that show each one’s share.'],
        ['site-utm', 'Campaigns', 'UTM source, medium, campaign, term and content, side by side.'],
        ['site-tech', 'Technology', 'Browsers and versions, systems, devices, languages, time zones and networks.'],
        ['site-events', 'Events', 'Goals with their conversions, the events of the period and the event log.'],
        ['site-geo-dark', 'Dark', 'Light, dark, or the system’s.'],
    ]; ?>
    <div class="tour-tabs" role="tablist" aria-label="The interface" data-tabs>
      <?php foreach ($tour as $i => [$n, $label]): ?><button type="button" role="tab" id="tab-<?= $n ?>" aria-controls="panel-<?= $n ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>"><?= e($label) ?></button><?php endforeach ?>
    </div>
    <?php foreach ($tour as $i => [$n, $label, $text]): ?>
      <div class="tour-panel" role="tabpanel" id="panel-<?= $n ?>" aria-labelledby="tab-<?= $n ?>"<?= $i === 0 ? '' : ' hidden' ?>>
        <?= shot($n, 'The '.$label.' screen of IndieStats', ['bare' => true, 'sizes' => '(max-width: 1200px) 100vw, 1150px']) ?>
        <p><?= e($text) ?></p>
      </div>
    <?php endforeach ?>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="feature flip">
      <div class="feature-text reveal">
        <span class="eyebrow">05 — The team</span>
        <h2>Sign in with the account you already have</h2>
        <p>Connect any OpenID Connect provider: people sign in with their company account, are created at their first sign-in if you want, and get their role from a group. Or keep passwords, with the second factor each person prefers.</p>
        <ul class="ticks">
          <li><strong>Presets</strong> — Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel</li>
          <li><strong>Single sign-on only</strong> — passwords stay for administrators, as the way back in</li>
          <li><strong>Second factors</strong> — a passkey, an authenticator app or codes by email</li>
          <li><strong>Base users</strong> — see only the sites assigned to them</li>
        </ul>
        <a class="more" href="/docs/single-sign-on/">Single sign-on <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('sso', 'Settings, single sign-on: a Keycloak provider with its callback address, and the switch for single sign-on only', ['bare' => true]) ?>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">06 — REST API</span>
        <h2>The same numbers, for your own code</h2>
        <p>A versioned REST API reads everything the interface shows — summary, time series, 21 breakdowns, countries, events, real time — and manages sites, goals, exports and users. Every route is described with OpenAPI.</p>
        <ul class="ticks">
          <li>One token per integration, with only the permissions you give it</li>
          <li>The same periods and filters as the interface, in your time zone</li>
          <li>A rate limit per token, and an expiry if you want one</li>
          <li>An <a href="/docs/mcp/">MCP server</a> for AI clients: one token per site, totals and never single visitors</li>
        </ul>
        <a class="more" href="/docs/rest-api/">The API <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= term([
            ['c' => 'curl https://stats.example.com/api/v1/sites/$SITE/summary?range=30d \\'],
            ['o' => [['  -H ', 'dim'], ['"Authorization: Bearer $TOKEN"', 'lime']], 'd' => 100],
            ['o' => [['{', 'dim'], ['"data"', 'key'], [': {', 'dim'], ['"totals"', 'key'], [': {', 'dim'], ['"visitors"', 'key'], [': 2526, ', 'dim'], ['"pageviews"', 'key'], [': 8288, …},', 'dim']], 'd' => 700],
            ['o' => [['  ', 'dim'], ['"previous"', 'key'], [': {', 'dim'], ['"totals"', 'key'], [': {', 'dim'], ['"visitors"', 'key'], [': 2044, ', 'dim'], ['"pageviews"', 'key'], [': 6599, …}}, …}}', 'dim']], 'd' => 100],
            ['wait' => 500],
            ['c' => 'curl …/breakdowns/sources?range=30d&per_page=3'],
            ['o' => [['google    ', 'lime'], ['2,893 pageviews · 864 visitors', 'dim']], 'd' => 600],
            ['o' => [['direct    ', 'lime'], ['2,765 pageviews · 903 visitors', 'dim']], 'd' => 100],
            ['o' => [['instagram ', 'lime'], ['1,423 pageviews · 468 visitors', 'dim']], 'd' => 100],
        ], ['title' => 'indiestats — api', 'prompt' => '~$']) ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">And also</span>
      <h2>What running it needs</h2>
    </div>
    <div class="connectors">
      <?php foreach ([
          ['/docs/exports/', 'archive', 'Excel exports', 'Any period and filters, in your language'],
          ['/docs/geolocation/', 'globe', 'Countries and networks', 'GeoLite2 and DB-IP, downloaded for you'],
          ['/docs/sign-in-security/', 'fingerprint', 'Passkeys and two-factor', 'An authenticator app, codes by email, or no password at all'],
          ['/docs/users-roles/', 'users', 'Roles', 'Administrators and base users with their sites'],
          ['/docs/languages-time-zones/', 'clock', 'Five languages', 'And every day in your time zone'],
          ['/docs/updates/', 'refresh', 'Self-updates', 'Nightly, with a backup and a way back'],
          ['/docs/scheduler-queue-backups/', 'database', 'Backups and retention', 'On the scheduler, to any disk'],
          ['/docs/cipi/', 'server', 'Cipi', 'A server and zero-downtime deploys, in one command'],
      ] as [$href, $i, $n, $t]): ?>
        <a class="connector reveal" href="<?= $href ?>"><?= icon($i) ?><span><b><?= e($n) ?></b><span><?= e($t) ?></span></span></a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?= mk_trust(['Privacy · GDPR · ownership', 'Measure your sites.<br>Not your visitors.', 'Most analytics follow people from site to site and keep the data somewhere else. IndieStats counts what a report needs, without cookies, on a server you own.'], [
    ['server', 'You own the numbers', 'Pageviews, sources, events and goals live in your database. Nothing is sent to an ad network or a data broker.', ['Self-hosted, MIT licence', 'As many sites as you like', 'Excel exports and a REST API']],
    ['scale', 'Privacy by design', 'Only what a report needs, kept only as long as you decide.', ['No cookies: a random ID per site and browser', 'No names, no emails, no cross-site profiles', 'Raw data deleted after the retention you set', 'GeoIP lookups run locally']],
    ['shield', 'Secure by default', 'Each person sees only what they should, and every change is on the record.', ['Users who see only their sites', 'Passkeys, two factors, single sign-on', 'Tokens with chosen permissions, an audit log']],
], 'privacy') ?>

<?= mk_audiences(['Built for', 'One analytics,<br>four ways to use it', 'No per-pageview pricing, no per-site plan: one install measures them all.'], [
    ['code', 'Developers', 'One line of code, then events and goals from anywhere.', ['Custom events with properties', 'REST API with OpenAPI', 'A realistic demo to build against']],
    ['building', 'Agencies', 'Every client site in one dashboard, and each client sees only theirs.', ['Users assigned to their sites', 'Excel exports in their language', 'Five interface languages']],
    ['cloud', 'Hosting providers', 'Include privacy-friendly analytics with your hosting, on your own servers.', ['Many sites, one installation', 'Allowed domains per site', 'Single sign-on with your accounts']],
    ['server', 'Sysadmins & DPOs', 'Analytics you can explain to a data protection officer, and run without surprises.', ['What is collected, documented', 'Retention, backups and updates on the scheduler', 'Audit log of sign-ins and changes']],
]) ?>

<?= mk_family(['Works with', 'Part of a family of tools<br>you host yourself', 'Deploy it in minutes, sign in with the accounts you already have.'], [
    ['Cipi', '/docs/cipi/', 'IndieStats is a Laravel app: Cipi deploys it on a subdomain of your VPS with HTTPS, the queue and the scheduler, and every site you host can be tracked from there.', 'Deploying with Cipi'],
    ['Checkin', 'https://github.com/andreapollastri/checkin', 'Single sign-on with Checkin, the family’s own login portal, among the presets — roles read from a groups claim.', 'Single sign-on'],
]) ?>

<section class="section section-alt" id="quickstart">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Quickstart</span>
      <h2>Five steps, a few minutes</h2>
      <p>Clone it, set it up, sign in, try the demo if you like — then run it and paste the snippet.</p>
    </div>
    <?= install_player() ?>
    <p style="text-align:center;margin-top:44px"><a class="btn btn-primary" href="/docs/installation/">Read the full guide <?= icon('arrow') ?></a></p>
  </div>
</section>

<section class="section" id="questions">
  <div class="wrap">
    <div class="section-head reveal"><span class="eyebrow">Questions</span><h2>Asked before installing</h2></div>
    <div class="faq">
      <?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= $a ?></p></details><?php endforeach ?>
    </div>
  </div>
</section>

<section class="cta-band">
  <svg class="sketch-ring" viewBox="0 0 100 100" aria-hidden="true"><path d="M50 4C76 3 97 22 96 50S74 97 48 96 3 76 4 49 26 5 52 6" fill="none" stroke="currentColor" stroke-width=".9" stroke-linecap="round"/></svg>
  <?= logo() ?>
  <h2>Know your visitors. Not who they are.</h2>
  <p>Open source, MIT. One Laravel app, your server, your database.</p>
  <div style="margin-top:32px"><?= install(INSTALL, 'install-cta') ?></div>
  <div class="hero-cta"><a class="btn btn-primary" href="/docs/installation/">Get started <?= icon('arrow') ?></a><a class="btn btn-ghost" href="<?= REPO ?>"><?= icon('github') ?> Star on GitHub</a></div>
</section>
<?php },
];
