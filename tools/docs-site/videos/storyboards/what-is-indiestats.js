/* What is IndieStats? Knowing what people read, without following them around. */
const S = (n) => '/docs/img/shots/' + n + '.webp';
boot({
  scenes: [
    { d: 5.2, draw(t) {
      brandMark(640, 230, 2.2, { p: P(t, .2, 1.0, E.lin) });
      heading('Meet IndieStats.', 640, 420, t, .9, { size: 88 });
      text('know what your visitors read — not who they are', 640, 492, { font: F.hand(42), align: 'center', c: C.ink2, p: P(t, 1.8, 3.0, E.lin) });
    } },
    { d: 8.2, draw(t) {
      person(160, 260, 1.0, { p: P(t, .1, .6), hair: 'curly', shirt: C.lime, mood: 'happy', laptop: true });
      bubble(220, 80, 330, 96, { p: P(t, .6, 1.0), tail: [200, 200], text: ['Which posts do people read?', 'Where do they come from?'], size: 26 });
      browser(560, 120, 330, 250, { p: P(t, 1.4, 1.9), url: 'any-analytics' });
      for (let i = 0; i < 3; i++) cookie(640 + i * 85, 250, .55, { p: P(t, 2.0 + i * .2, 2.4 + i * .2) });
      cloud(1080, 200, 1.0, { p: P(t, 2.6, 3.1), label: 'ad networks', font: F.hand(30) });
      for (let i = 0; i < 4; i++) { const k = ((t * .6 + i / 4) % 1); if (t > 3.0) dot(lerp(900, 1010, k), lerp(260, 220, k), 7, C.red, 1 - k * .5); }
      text('your visitors, followed', 1060, 330, { font: F.hand(32), align: 'center', p: P(t, 3.6, 4.3, E.lin) });
      text('from site to site', 1060, 372, { font: F.hand(32), align: 'center', c: C.red, p: P(t, 4.0, 4.7, E.lin) });
      caption('Most analytics answer by following people around the web.', t, .9, 8.2, { hl: 'following people', size: 31 });
    } },
    { d: 8.2, draw(t) {
      const map = screen(60, 70, 760, 490, { p: P(t, .1, .5), img: S('site-snippet'), url: 'stats.example.com/sites/northwind', focus: [.58, .5, 1.5], k: P(t, .9, 2.0) });
      if (t > 2.3) { const [x, y] = map(.58, .55); ring(x, y, 250, 60, { p: P(t, 2.3, 3.0), c: C.limeInk }); }
      cookie(1000, 170, .8, { p: P(t, 2.8, 3.2) }); cross(1000, 170, 1.8, { p: P(t, 3.2, 3.6) });
      note(870, 260, 360, 110, ['no cookies: a random ID', 'per site and browser'], { p: P(t, 3.6, 4.1), rot: .03, fill: C.limeSoft });
      note(880, 410, 340, 90, ['sent to your server only'], { p: P(t, 4.4, 4.9), rot: -.03 });
      caption('One line of code before </body>. No cookies.', t, .9, 8.2, { hl: 'No cookies.' });
    } },
    { d: 8.4, draw(t) {
      const map = screen(60, 70, 760, 490, { p: P(t, .1, .5), img: S('site'), url: 'stats.example.com/sites/northwind', focus: [.5, .36, 1.45], k: P(t, .9, 2.0) });
      if (t > 2.4) { const [x, y] = map(.23, .37); ring(x, y, 80, 60, { p: P(t, 2.4, 3.0), c: C.limeInk }); }
      counter(1040, 220, 0, 2506, P(t, 2.4, 3.6), { size: 74, p: P(t, 2.3, 2.6) });
      text('visitors this month', 1040, 268, { font: F.hand(32), align: 'center', p: P(t, 2.8, 3.4, E.lin) });
      chip(1040, 340, '+23% vs the month before', { p: P(t, 3.6, 4.0), align: 'center', size: 22, fill: C.limeSoft });
      text('pages · sources · campaigns ·', 1040, 430, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 4.4, 5.1, E.lin) });
      text('countries · devices · events', 1040, 468, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 4.8, 5.5, E.lin) });
      caption('Every figure next to the period before: up, down, by how much.', t, .9, 8.4, { hl: 'up, down, by how much.', size: 31 });
    } },
    { d: 8.2, draw(t) {
      const map = screen(60, 70, 760, 490, { p: P(t, .1, .5), img: S('site-filtered'), url: 'stats.example.com/sites/northwind', focus: [.42, .3, 1.6], k: P(t, .9, 2.0) });
      if (t > 2.3) { const [x, y] = map(.39, .255); ring(x, y, 200, 30, { p: P(t, 2.3, 3.0), c: C.limeInk }); }
      note(870, 140, 360, 120, ['the autumn campaign,', 'on phones only'], { p: P(t, 2.8, 3.3), rot: .03 });
      note(880, 310, 340, 110, ['every chart, table', 'and export follows'], { p: P(t, 3.8, 4.3), rot: -.03, fill: C.limeSoft });
      text('21 filters, a click away', 1050, 500, { font: F.hand(32), align: 'center', p: P(t, 4.6, 5.3, E.lin) });
      caption('Did the campaign work on phones? Two clicks, and you know.', t, .9, 8.2, { hl: 'Two clicks', size: 31 });
    } },
    { d: 7.6, draw(t) {
      const map = screen(60, 70, 760, 490, { p: P(t, .1, .5), img: S('site-realtime'), url: 'stats.example.com/…/realtime', focus: [.55, .45, 1.3], k: P(t, .8, 1.8) });
      dot(1000, 180, 10, C.lime, .5 + .5 * Math.sin(t * 6)); text('live', 1030, 188, { font: F.title(26, 800), p: P(t, 1.6, 2.0) });
      counter(1040, 300, 0, 12, P(t, 2.0, 3.0), { size: 90, p: P(t, 1.9, 2.2) });
      text('people on the site right now', 1040, 350, { font: F.hand(30), align: 'center', p: P(t, 2.6, 3.3, E.lin) });
      caption('And who is on the site right now, every ten seconds.', t, .9, 7.6, { hl: 'right now' });
    } },
    { d: 7.0, draw(t) {
      const cols = [['on your server', () => house(250, 260, 1.4, { p: P(t, .2, .7), roof: C.lime }), 'nothing sent to anyone else'], ['no profiles', () => cookie(640, 240, 1.1, { p: P(t, .6, 1.1) }), 'no cookies, no names, no tracking'], ['every site', () => globe(1030, 240, 80, { p: P(t, 1.0, 1.5) }), 'one install, as many as you like']];
      cols.forEach(([h, draw, sub], i) => { draw(); text(h, 250 + i * 390, 420, { font: F.title(32, 800), align: 'center', p: P(t, .5 + i * .4, 1.0 + i * .4) }); text(sub, 250 + i * 390, 465, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, .9 + i * .4, 1.6 + i * .4, E.lin) }); });
      if (t > 1.4) cross(640, 240, 2.6, { p: P(t, 1.4, 1.9) });
      caption('On your server, without profiles, for every site you run.', t, .9, 7.0, { hl: 'without profiles' });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Know your visitors. Not who they are.', 'free and open source · self-hosted · built with Laravel', { size: 50, ul: 'Not who they are.' }); } },
  ],
}, [S('site-snippet'), S('site'), S('site-filtered'), S('site-realtime')]);
