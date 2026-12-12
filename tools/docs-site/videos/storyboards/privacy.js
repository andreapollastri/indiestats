/* What IndieStats collects, and what it does not. */
boot({
  scenes: [
    { d: 4.8, draw(t) {
      titleCard(t, 'Privacy · GDPR · ownership', 'Measured, not followed.', { sub: 'what IndieStats keeps, for how long, and where', ul: 'not followed.', size: 72 });
    } },
    { d: 8.6, draw(t) {
      person(160, 260, 1.0, { p: P(t, .1, .6), hair: 'long', shirt: C.pink, mood: 'happy' });
      browser(300, 120, 340, 280, { p: P(t, .4, 1.0), url: 'your-site.com' });
      text('localStorage', 470, 230, { font: F.mono(20, 700), align: 'center', p: P(t, 1.2, 1.8, E.lin) });
      text('id: 7c1e-…', 470, 270, { font: F.mono(20), align: 'center', c: C.limeInk, p: P(t, 1.5, 2.1, E.lin) });
      text('random, per site and browser', 470, 450, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 2.0, 2.8, E.lin) });
      cookie(850, 200, .9, { p: P(t, 2.8, 3.2) }); cross(850, 200, 2, { p: P(t, 3.2, 3.7) });
      text('no cookies', 850, 300, { font: F.hand(38), align: 'center', p: P(t, 3.4, 4.0, E.lin) });
      text('no name, no email, no profile across sites', 1000, 420, { font: F.hand(32), align: 'center', p: P(t, 4.4, 5.2, E.lin) });
      caption('A random ID per site and browser. No cookies, no profiles.', t, 1.0, 8.6, { hl: 'No cookies', size: 31 });
    } },
    { d: 9.0, draw(t) {
      const kept = ['page, title, query', 'source and UTM tags', 'browser, OS, device', 'language and time zone', 'country (optional)', 'time on page, outbound clicks'];
      shape(SH.rect(70, 100, 520, 440, 20, 8), { p: P(t, .1, .6), fill: C.card, w: 3.2 });
      text('what is kept', 330, 150, { font: F.title(36, 800), align: 'center', p: P(t, .4, .9) });
      kept.forEach((l, i) => { check(110, 210 + i * 52, .6, { p: P(t, .8 + i * .35, 1.1 + i * .35) }); text(l, 140, 222 + i * 52, { font: F.hand(32), p: P(t, .9 + i * .35, 1.4 + i * .35, E.lin) }); });
      clock(860, 230, 80, { p: P(t, 2.8, 3.3), angle: t * 4 });
      text('raw data: deleted after the retention', 900, 370, { font: F.hand(34), align: 'center', p: P(t, 3.4, 4.2, E.lin) });
      text('you set, every night', 900, 415, { font: F.hand(34), align: 'center', p: P(t, 3.8, 4.6, E.lin) });
      text('sites and goals stay', 900, 470, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 4.6, 5.3, E.lin) });
      caption('Only what a report needs, deleted when it is no longer needed.', t, 1.0, 9.0, { hl: 'Only what a report needs', size: 30 });
    } },
    { d: 8.4, draw(t) {
      house(260, 300, 1.7, { p: P(t, .1, .6), roof: C.lime }); brandMark(260, 320, .7, { p: P(t, .6, 1.0) });
      text('your server, your country', 260, 470, { font: F.hand(36), align: 'center', p: P(t, .8, 1.4, E.lin) });
      cloud(820, 170, 1.0, { p: P(t, 1.4, 1.9), label: 'ad networks', font: F.hand(30) });
      cloud(1080, 260, .9, { p: P(t, 1.6, 2.1), label: 'data brokers', font: F.hand(28) });
      cross(950, 220, 2.4, { p: P(t, 2.4, 3.0) });
      text('nothing sent to anyone else', 950, 400, { font: F.hand(36), align: 'center', p: P(t, 3.0, 3.8, E.lin) });
      text('GeoIP lookups run locally', 950, 450, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 3.6, 4.4, E.lin) });
      caption('Everything stays on your server: no third party, no processor.', t, 1.0, 8.4, { hl: 'no third party', size: 31 });
    } },
    { d: 8.0, draw(t) {
      shield(240, 300, 1.6, { p: P(t, .1, .7), hatch: true });
      const s = ['passkeys & two factors', 'single sign-on', 'users see only their sites', 'tokens with chosen permissions', 'audit log', 'backups & self-updates'];
      s.forEach((l, i) => chip(450 + (i % 2) * 380, 170 + Math.floor(i / 2) * 110, l, { p: P(t, 1.0 + i * .4, 1.4 + i * .4), size: 22, fill: i % 3 === 0 ? C.limeSoft : C.card, icon: 'check' }));
      caption('Secure by default, and open source under the MIT licence.', t, 1.0, 8.0, { hl: 'Secure by default', size: 31 });
    } },
    { d: 6.0, draw(t) { endCard(t, 'Your stats. Your server. Your rules.', 'privacy-friendly analytics you host yourself', { size: 52, ul: 'Your rules.' }); } },
  ],
});
