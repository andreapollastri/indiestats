/* What is IndieStats? The main explainer (home page). */
boot({
  scenes: [
    { d: 5.4, draw(t) {
      brandMark(640, 240, 2.3, { p: P(t, .2, 1.1, E.lin) });
      heading('Meet IndieStats.', 640, 430, t, 1.0, { size: 88 });
      text('privacy-friendly web analytics, on your own server', 640, 500, { font: F.hand(42), align: 'center', c: C.ink2, p: P(t, 1.9, 3.0, E.lin) });
      sparkle(440, 190, 1, { p: P(t, 1.4, 1.8) }); sparkle(840, 300, .8, { p: P(t, 1.6, 2.0) });
    } },
    { d: 8.4, draw(t) {
      person(200, 260, 1.05, { p: P(t, .1, .6), hair: 'curly', shirt: C.amber, mood: t > 3.6 ? 'worried' : 'happy' });
      browser(360, 120, 360, 280, { p: P(t, .4, 1.0), url: 'your-site.com' });
      for (let i = 0; i < 3; i++) cookie(450 + i * 90, 270, .6, { p: P(t, 1.2 + i * .25, 1.6 + i * .25) });
      cloud(1000, 180, 1.1, { p: P(t, 2.0, 2.5), label: 'ad networks', font: F.hand(32) });
      for (let i = 0; i < 4; i++) { const k = ((t * .6 + i / 4) % 1); if (t > 2.4) dot(lerp(730, 900, k), lerp(260, 200, k), 7, C.red, 1 - k * .5); }
      text('visitors followed', 1000, 330, { font: F.hand(34), align: 'center', p: P(t, 3.0, 3.6, E.lin) });
      text('from site to site', 1000, 375, { font: F.hand(34), align: 'center', p: P(t, 3.4, 4.0, E.lin) });
      caption('Most analytics follow your visitors and send them elsewhere.', t, 1.0, 8.4, { hl: 'send them elsewhere.', size: 31 });
    } },
    { d: 8.4, draw(t) {
      browser(70, 120, 360, 280, { p: P(t, .1, .6), url: 'your-site.com' });
      text('<script async src=…>', 250, 280, { font: F.mono(18, 700), align: 'center', c: C.limeInk, p: P(t, .6, 1.4, E.lin) });
      text('one line', 250, 450, { font: F.hand(34), align: 'center', p: P(t, 1.2, 1.8, E.lin) });
      arrow(450, 260, 620, 260, { p: P(t, 1.6, 2.2), bend: -.15 });
      server(640, 140, 200, 230, { p: P(t, 1.8, 2.4), mood: 'happy' }); brandMark(740, 120, .55, { p: P(t, 2.2, 2.6) });
      const no = [['no cookies', 1010, 170], ['a random ID per browser', 1010, 240], ['nothing sent to anyone else', 1010, 310], ['raw data deleted after retention', 1010, 380]];
      no.forEach(([l, x, y], i) => { check(x - 175, y - 8, .6, { p: P(t, 2.8 + i * .5, 3.1 + i * .5) }); text(l, x - 150, y, { font: F.hand(32), p: P(t, 2.9 + i * .5, 3.5 + i * .5, E.lin) }); });
      cookie(980, 500, .6, { p: P(t, 2.6, 3.0) }); cross(980, 500, 1.4, { p: P(t, 3.0, 3.5) });
      caption('One line of code. Your stats, on your server, without cookies.', t, 1.0, 8.4, { hl: 'without cookies.', size: 30 });
    } },
    { d: 9.0, draw(t) {
      const tabs = ['Summary', 'Real time', 'Content', 'Traffic', 'Campaigns', 'Technology', 'Geography', 'Visitors', 'Events'];
      tabs.forEach((l, i) => chip(60 + (i % 5) * 150, 120 + Math.floor(i / 5) * 56, l, { p: P(t, .1 + i * .15, .4 + i * .15), size: 19, h: 36, fill: i === 0 ? C.limeSoft : C.card }));
      chart(70, 260, 500, 240, { p: P(t, 1.4, 3.2), pts: [.3, .38, .34, .5, .46, .62, .58, .72, .7, .86] });
      text('every figure against the period before', 320, 550, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 2.8, 3.6, E.lin) });
      donut(780, 320, 100, [[.46, C.lime], [.28, C.cyan], [.16, C.amber], [.1, C.pink]], { p: P(t, 2.0, 3.0) });
      text('sources', 780, 460, { font: F.hand(30), align: 'center', p: P(t, 2.8, 3.4, E.lin) });
      globe(1070, 320, 100, { p: P(t, 3.0, 3.6) });
      text('countries', 1070, 460, { font: F.hand(30), align: 'center', p: P(t, 3.4, 4.0, E.lin) });
      chip(1060, 140, '21 filters, one click', { p: P(t, 4.4, 4.8), align: 'center', size: 24, fill: C.limeSoft });
      caption('Nine views per site, twenty-one filters, every figure compared.', t, 1.0, 9.0, { hl: 'twenty-one filters', size: 30 });
    } },
    { d: 8.4, draw(t) {
      const sites = ['shop.example', 'blog.example', 'docs.example', 'app.example'];
      sites.forEach((s, i) => { card(70 + (i % 2) * 280, 110 + Math.floor(i / 2) * 170, 250, 140, { p: P(t, .1 + i * .25, .5 + i * .25), title: s, sub: (12 + i * 7) + ' online', lines: 0 }); chart(90 + (i % 2) * 280, 190 + Math.floor(i / 2) * 170, 210, 50, { p: P(t, .6 + i * .25, 1.6 + i * .25), dots: false, w: 3, pts: [.2, .4, .3, .6, .5, .8].map((v) => (v + i * .07) % 1) }); });
      text('as many sites as you like', 330, 480, { font: F.hand(32), align: 'center', p: P(t, 1.6, 2.4, E.lin) });
      flag(760, 220, 1.0, { p: P(t, 2.4, 2.9) });
      text('goals & custom events', 900, 220, { font: F.hand(34), p: P(t, 2.8, 3.4, E.lin) });
      doc(760, 320, 130, 160, { p: P(t, 3.4, 3.9), title: '.xlsx', lines: 5 });
      text('Excel exports, a REST API', 920, 400, { font: F.hand(34), p: P(t, 3.8, 4.4, E.lin) });
      caption('Every site in one dashboard, with goals, exports and an API.', t, 1.0, 8.4, { hl: 'one dashboard', size: 31 });
    } },
    { d: 6.2, draw(t) { endCard(t, 'Know your visitors. Not who they are.', 'free and open source · self-hosted · built with Laravel', { size: 50, ul: 'Not who they are.' }); } },
  ],
});
