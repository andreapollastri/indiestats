<?php

/**
 * Builds indiestats.web.ap.it into docs/ (what Netlify publishes): the pages of pages/*.php in the layout, the search
 * index, the sitemap, robots.txt, llms.txt and llms-full.txt, the web manifest, the map of the old one-page anchors,
 * and the assets with a version in their address.
 *
 *   php tools/docs-site/build.php
 *
 * No dependency: PHP 8.1 and this folder. The pictures (media.mjs) and the social cards (og.mjs) are made by the
 * Node scripts beside it, and only when they change.
 */

declare(strict_types=1);

const SITE = 'https://indiestats.web.ap.it';
const REPO = 'https://github.com/andreapollastri/indiestats';

$src = __DIR__;
$root = dirname(__DIR__, 2);
$out = $root.'/docs';
define('VERSION', trim((string) file_get_contents($root.'/VERSION')) ?: '0.0.0');

require $src.'/helpers.php';

// ------------------------------------------------------------------ assets

// The anchors of the one-page site of IndieStats 1 (indiestats.web.ap.it/#install…), and where each one lives now.
$legacy = json_decode((string) file_get_contents($src.'/legacy.json'), true, 512, JSON_THROW_ON_ERROR);
$legacyJs = "// The anchors of the one-page site (indiestats.web.ap.it/#…), and the page each one lives on now. Built by build.php from legacy.json.\n"
    .'window.INDIESTATS_LEGACY = '.json_encode($legacy, JSON_UNESCAPED_SLASHES).";\n"
    ."(function () { var h = location.hash.slice(1), to = h && window.INDIESTATS_LEGACY[decodeURIComponent(h)]; if (to) location.replace(to); })();\n";

$assets = [];
@mkdir($out.'/assets/fonts', 0755, true);
foreach (['site.css' => null, 'site.js' => null, 'legacy.js' => $legacyJs] as $file => $body) {
    $body ??= (string) file_get_contents($src.'/assets/'.$file);
    file_put_contents($out.'/assets/'.$file, $body);
    $assets[$file] = '/assets/'.$file.'?v='.substr(sha1($body), 0, 10);
}
foreach (glob($src.'/assets/fonts/*') ?: [] as $font) {
    copy($font, $out.'/assets/fonts/'.basename($font));
}
$GLOBALS['assets'] = $assets;

// ------------------------------------------------------------------ pages

$pages = [];
foreach (glob($src.'/pages/*.php') ?: [] as $file) {
    $page = require $file;
    $page['file'] = 'tools/docs-site/pages/'.basename($file);
    $pages[$page['path']] = $page;
}
// The docs are written once, in README.md, UPGRADING.md and CHANGELOG.md: readme-pages.php turns each section into a page.
foreach (require $src.'/readme-pages.php' as $page) {
    $pages[$page['path']] = $page;
}

$GLOBALS['docsNav'] = docs_nav($pages);
$GLOBALS['pages'] = $pages;
$search = [];
$full = [];

foreach ($pages as $path => $page) {
    $GLOBALS['page'] = $page;
    ob_start();
    ($page['body'])();
    $content = (string) ob_get_clean();
    $content = videos_for($path).$content;
    [$content, $toc] = anchor_headings($content, ($page['layout'] ?? 'docs') === 'docs');
    $page['toc'] = $toc;
    $GLOBALS['page'] = $page;

    ob_start();
    require $src.'/partials/layout.php';
    $html = (string) ob_get_clean();
    // Blank lines out, except inside <pre>, where they are content.
    $html = implode('', array_map(
        static fn (string $part): string => str_starts_with($part, '<pre') ? $part : (preg_replace("/\n\s*\n+/", "\n", $part) ?? $part),
        preg_split('/(<pre\b.*?<\/pre>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html]
    ));

    $target = $path === '/404.html' ? $out.'/404.html' : $out.rtrim($path, '/').'/index.html';
    @mkdir(dirname($target), 0755, true);
    file_put_contents($target, $html);

    if (($page['index'] ?? true) === true) {
        foreach (sections($content, $page) as $entry) {
            $search[] = $entry;
        }
        $full[] = '# '.html_entity_decode(strip_tags($page['h1'] ?? $page['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8')."\n\nURL: ".SITE.$path."\n\n".($page['description'] ?? '')."\n\n".text_of($content, true);
    }
    echo str_pad($path, 34).' '.number_format(strlen($html) / 1024, 1)." KB\n";
}

// Every link inside the site leads to a page that exists, and every #anchor to an id on it.
$ids = [];
foreach (glob($out.'/{,*/,*/*/}index.html', GLOB_BRACE) ?: [] as $f) {
    $p = '/'.trim(substr(dirname($f), strlen($out)), '/').'/';
    $p = $p === '//' ? '/' : $p;
    preg_match_all('/\sid="([^"]+)"/', (string) file_get_contents($f), $m);
    $ids[$p] = array_flip($m[1]);
}
$broken = 0;
foreach ($ids as $p => $_) {
    $f = $out.rtrim($p, '/').'/index.html';
    preg_match_all('/href="(\/[^"#?]*)?(?:#([^"]+))?"/', (string) file_get_contents($f), $m, PREG_SET_ORDER);
    foreach ($m as $link) {
        $to = ($link[1] ?? '') === '' ? $p : $link[1];
        if (preg_match('~\.(svg|png|ico|webp|mp4|woff2|txt|xml|json|webmanifest|css|js)$~', $to) || str_starts_with($to, '/img/') || str_starts_with($to, '/og/')) {
            continue;
        }
        if (! isset($ids[$to]) || (isset($link[2]) && $link[2] !== '' && ! isset($ids[$to][$link[2]]))) {
            fwrite(STDERR, "! broken link on {$p}: {$link[0]}\n");
            $broken++;
        }
    }
}
foreach ($legacy as $anchor => $to) {
    [$p, $h] = array_pad(explode('#', $to, 2), 2, null);
    if (! isset($ids[$p]) || ($h !== null && ! isset($ids[$p][$h]))) {
        fwrite(STDERR, "! legacy #{$anchor} → {$to} leads nowhere\n");
        $broken++;
    }
}

file_put_contents($out.'/search.json', json_encode($search, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

// ------------------------------------------------------------------ sitemap, robots, llms, manifest

$today = date('Y-m-d');
$urls = '';
foreach ($pages as $path => $page) {
    if (($page['index'] ?? true) !== true) {
        continue;
    }
    $priority = $path === '/' ? '1.0' : ($path === '/docs/' || $path === '/docs/installation/' || $path === '/docs/tracking/' ? '0.9' : '0.8');
    $urls .= '  <url><loc>'.SITE.$path."</loc><lastmod>{$today}</lastmod><priority>{$priority}</priority></url>\n";
}
file_put_contents($out.'/sitemap.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$urls}</urlset>\n");
file_put_contents($out.'/robots.txt', "User-agent: *\nAllow: /\n\nSitemap: ".SITE."/sitemap.xml\n");

$llms = "# IndieStats

> IndieStats is open-source (MIT), self-hosted, privacy-friendly web analytics built with Laravel (andreapollastri/indiestats): many sites in one installation; pageviews, sources, campaigns, countries, networks, devices, custom events and goals; real time; 21 filters; Excel exports; no cookies and no third parties. Administrators and base users, two-factor authentication, single sign-on with any OpenID Connect provider, a REST API described with OpenAPI, self-updates. The interface speaks five languages.

"
    .'Install: `'.INSTALL.'` on a server with PHP 8.6 (8.4 or newer) and Composer. The whole documentation as one text file: '.SITE.'/llms-full.txt
';
foreach (nav_sections() as $section => $paths) {
    $llms .= "
## {$section}

";
    foreach ($paths as $p) {
        if (isset($pages[$p])) {
            $llms .= '- ['.$pages[$p]['title'].']('.SITE.$p.'): '.($pages[$p]['description'] ?? '').'
';
        }
    }
}
$llms .= '
## Elsewhere

- [Source and README]('.REPO.'): IndieStats on GitHub
- [Changelog]('.REPO.'/blob/main/CHANGELOG.md)
- [Cipi](https://cipi.sh/): servers and deploys for Laravel, where IndieStats runs well
';
file_put_contents($out.'/llms.txt', $llms);
file_put_contents($out.'/llms-full.txt', preg_replace('/[ \t]+$/m', '', '# IndieStats '.VERSION." — the documentation\n\nSource: ".SITE."/\n\n".implode("\n\n---\n\n", $full)."\n"));

file_put_contents($out.'/site.webmanifest', json_encode([
    'name' => 'IndieStats',
    'short_name' => 'IndieStats',
    'description' => 'Privacy-friendly web analytics you host yourself.',
    'start_url' => '/',
    'display' => 'standalone',
    'background_color' => '#f5f9f9',
    'theme_color' => '#0c1929',
    'icons' => [
        ['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => '/icon-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

// The social cards og.mjs draws: one per page.
$cards = [];
foreach ($pages as $path => $page) {
    $cards[] = ['slug' => og_slug($path), 'title' => $page['og']['title'] ?? $page['title'], 'kicker' => $page['og']['kicker'] ?? 'IndieStats', 'path' => $path];
}
@mkdir($out.'/og', 0755, true);
file_put_contents($src.'/og-cards.json', json_encode($cards, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

echo "\n".count($pages).' pages, '.count($search).' search entries'.($broken ? ", {$broken} broken links" : '')." → docs/\n";
exit($broken ? 1 : 0);
