/* Product demo: the real panel, every site, one site, a filter, real time */
bootDemo({
  "kicker": "Demo · Web panel",
  "title": "Every site, every visit, in real time",
  "sub": "The real panel, on a year of demo traffic: about a minute.",
  "cta": "indiestats.web.ap.it/docs/installation",
  "points": ["One line of code, no cookies", "Nine views per site, twenty-one filters", "Every site you run, in one dashboard"],
  "chapters": [
    { "clip": "glance", "label": "Every site at a glance", "sub": "One dashboard for all of them", "short": "Dashboard", "pick": [0, 1],
      "caps": ["All your sites together, against the period before.", "A card per site: its trend, and who is on it right now."] },
    { "clip": "site", "label": "Open a site", "sub": "Nine views, every figure compared", "short": "A site", "pick": [0, 2, 3],
      "caps": ["Visitors, pageviews, time on page, outbound clicks — each against the period before.", "Day by day, or hour by hour, in your time zone.", "Content, traffic, campaigns, technology, geography, visitors, events."] },
    { "clip": "narrow", "label": "Narrow it down", "sub": "Twenty-one filters", "short": "Filters", "pick": [0, 1, 3],
      "caps": ["Today, the last 30 days, 12 months — or any two days.", "Filter by page, source, campaign, event, device, country…", "One campaign, on phones only: every figure, chart and table follows."] },
    { "clip": "live", "label": "Watch it live", "sub": "Refreshed every ten seconds", "short": "Real time", "pick": [0, 2, 3],
      "caps": ["Who is on the site right now.", "The latest pageviews: which page, from where, how long ago.", "And where your visitors are, on a map."] },
    { "clip": "setup", "label": "Add a site", "sub": "One line, no cookies", "short": "Add a site", "pick": [1, 2],
      "caps": ["A name, and the domains allowed to send data.", "Paste one line before </body>. No cookies."] }
  ]
});
