/* Sign-in, single sign-on, roles and the audit log of IndieStats. Made from the shared template of the videos kit. */
boot({
  scenes: [
    { d: 4.6, draw(t) {
      titleCard(t, 'Sign-in & security', 'One account, every door.', { sub: 'two factors, single sign-on, roles, an audit log', ul: 'every door.', size: 70 });
    } },
    { d: 8.4, draw(t) {
      person(220, 250, 1.1, { p: P(t, .1, .6), hair: 'short', shirt: C.lime, mood: 'happy' });
      bricks(470, 100, 170, 420, { p: P(t, .3, 1.0), doors: [{ y: 230, h: 130, label: t > 4.6 ? 'open' : '', closed: t < 4.6 }] });
      key(400, 200, .9, { p: P(t, 1.2, 1.6), rot: -.2 });
      text('password', 400, 150, { font: F.hand(30), align: 'center', p: P(t, 1.3, 1.8, E.lin) });
      const f = [['an authenticator app', 900, 170, () => phone(780, 175, .62, { p: P(t, 2.0, 2.4), code: '482 913' })],
        ['a passkey', 900, 300, () => key(800, 300, .7, { p: P(t, 2.6, 3.0), fill: C.lime })],
        ['a code by email', 900, 430, () => envelope(800, 430, .62, { p: P(t, 3.2, 3.6) })]];
      f.forEach(([l, x, y, draw], i) => { draw(); text(l, x, y + 12, { font: F.hand(38), p: P(t, 2.2 + i * .6, 2.8 + i * .6, E.lin) }); });
      text('+ one second factor, each person’s choice', 980, 540, { font: F.hand(34), align: 'center', c: C.ink2, p: P(t, 4.0, 4.8, E.lin) });
      check(560, 205, 1, { p: P(t, 4.6, 5.0) });
      caption('A password, then a second factor: app, passkey or email.', t, 1.0, 8.4, { hl: 'second factor', size: 31 });
    } },
    { d: 8.8, draw(t) {
      building(70, 160, 220, 300, { p: P(t, .1, .7), sign: 'your company' });
      const idp = ['Checkin', 'Entra ID', 'Google', 'Okta', 'Keycloak', 'any OpenID Connect'];
      idp.forEach((l, i) => chip(470, 130 + i * 62, l, { p: P(t, .8 + i * .25, 1.2 + i * .25), align: 'center', size: 22, fill: i === 0 ? C.limeSoft : C.card }));
      arrow(300, 310, 360, 310, { p: P(t, .6, 1.0), bend: 0 });
      arrow(600, 310, 780, 300, { p: P(t, 2.6, 3.2), bend: -.15 });
      text('PKCE · verified ID tokens', 690, 260, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 3.0, 3.6, E.lin) });
      server(820, 170, 210, 240, { p: P(t, 2.2, 2.8), mood: 'happy' });
      brandMark(925, 150, .55, { p: P(t, 2.6, 3.0) });
      chip(925, 480, 'roles from the provider', { p: P(t, 4.2, 4.6), align: 'center', size: 22, fill: C.limeSoft });
      text('one account, created at the first sign-in', 925, 540, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 4.8, 5.6, E.lin) });
      caption('Single sign-on with the account of your organisation.', t, 1.0, 8.8, { hl: 'Single sign-on', size: 31 });
    } },
    { d: 8.6, draw(t) {
      const ppl = [["administrator","bun",C.lime],["user: 2 sites","short",C.amber],["user: 1 site","curly",C.cyan],["user: 3 sites","long",C.pink]];
      ppl.forEach(([lab, hair, shirt], i) => {
        const x = 150 + i * 190;
        person(x, 170, .72, { p: P(t, .1 + i * .3, .6 + i * .3), hair, shirt, mood: 'happy' });
        chip(x, 330, lab, { p: P(t, .5 + i * .3, .9 + i * .3), align: 'center', size: 19, fill: i === 0 ? C.limeSoft : C.card });
      });
      ledger(170, 420, [{ t: '09:12 · sign-in', s: 'with a passkey', u: 'anna@acme.test' }, { t: '09:15 · site', s: 'shop.example added', u: 'luca@acme.test' }, { t: '09:20 · user', s: 'sites assigned to Luca', u: 'anna@acme.test' }], { p: P(t, 2.6, 4.4, E.lin), bw: 280, bh: 110, gap: 46 });
      text('who, from where, when', 1050, 200, { font: F.hand(38), align: 'center', p: P(t, 4.6, 5.4, E.lin) });
      text('kept as long as the GDPR asks,', 1050, 250, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.2, 6.0, E.lin) });
      text('then deleted', 1050, 290, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.6, 6.2, E.lin) });
      caption('Administrators and users who see only their sites, and an audit log.', t, 1.0, 8.6, { hl: 'audit log', size: 31 });
    } },
    { d: 5.8, draw(t) { endCard(t, 'Your team, signed in safely.', 'passkeys · two factors · single sign-on · audit log', { size: 54, ul: 'safely.' }); } },
  ],
});
