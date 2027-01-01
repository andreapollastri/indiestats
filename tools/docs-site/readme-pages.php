<?php

/**
 * The docs, from the files people already read on GitHub: every "## " section of README.md is a page, and so are
 * UPGRADING.md and CHANGELOG.md. One text to keep right; the site only frames it (helpers.php draws the code blocks,
 * the tables, the notes and the screenshots).
 *
 * A picture written as ![alt](docs/img/shots/<name>-1080.webp) becomes shot('<name>', alt): framed, with its sizes.
 */

declare(strict_types=1);

// Inside a function: build.php requires this file in its own scope, and its variables must not meet these.
return (static function (): array {

/** README section (or file) → [address, title, lead]. Add a page here and in nav_sections() of helpers.php. */
$map = [
    'Features' => ['/docs/', 'Overview', 'Everything IndieStats does, and where each part is explained.'],
    'Requirements' => ['/docs/requirements/', 'Requirements', null],
    'Installation' => ['/docs/installation/', 'Installation', 'From an empty folder to the first sign-in.'],
    'Try the Demo' => ['/docs/demo/', 'Try the demo', 'Five sites and a year of traffic, to see every screen at work.'],
    'Tracking Your Sites' => ['/docs/tracking/', 'Tracking your sites', 'A site, its allowed domains, and one line of code on its pages.'],
    'Custom Events & Goals' => ['/docs/events-goals/', 'Events and goals', 'What visitors do besides reading: sent from your pages, followed as goals.'],
    'What Is Collected' => ['/docs/what-is-collected/', 'What is collected', 'Every field IndieStats stores, where it comes from, and how long it stays.'],
    'Reading the Statistics' => ['/docs/statistics/', 'Reading the statistics', 'The dashboard, the nine tabs of a site, periods and real time.'],
    'Filters' => ['/docs/filters/', 'Filters', 'Twenty-one ways to narrow every figure, chart, table and export.'],
    'Excel Exports' => ['/docs/exports/', 'Excel exports', null],
    'Users & Roles' => ['/docs/users-roles/', 'Users and roles', null],
    'Sign-in & Security' => ['/docs/sign-in-security/', 'Sign-in and security', null],
    'Single Sign-On' => ['/docs/single-sign-on/', 'Single sign-on', 'Any OpenID Connect provider: Entra ID, Google, Okta, Keycloak, Authentik and more.'],
    'Audit Log' => ['/docs/audit-log/', 'Audit log', 'Who signed in, who tried, and who changed what — kept the way the GDPR asks.'],
    'REST API' => ['/docs/rest-api/', 'REST API', 'Versioned, described with OpenAPI, one token per integration.'],
    'MCP Server' => ['/docs/mcp/', 'MCP server', 'Your statistics for an AI client: one address and one token per site, totals and never single visitors.'],
    'Languages & Time Zones' => ['/docs/languages-time-zones/', 'Languages and time zones', null],
    'Configuration' => ['/docs/configuration/', 'Configuration', 'Every setting of <code>.env</code>, in one table.'],
    'Geolocation' => ['/docs/geolocation/', 'Geolocation', 'Countries and networks from an IP address, with two free databases.'],
    'Scheduler, Queue & Backups' => ['/docs/scheduler-queue-backups/', 'Scheduler, queue and backups', null],
    'Updates' => ['/docs/updates/', 'Updates', 'IndieStats keeps itself up to date, with a backup and a way back.'],
    'Production' => ['/docs/production/', 'Production', null],
    'Deploying with Cipi' => ['/docs/cipi/', 'Deploying with Cipi', null],
    'Public Endpoints' => ['/docs/public-endpoints/', 'Public endpoints', null],
    'Development' => ['/docs/development/', 'Development', null],
    'Troubleshooting' => ['/docs/troubleshooting/', 'Troubleshooting', null],
    'file:UPGRADING.md' => ['/docs/upgrading/', 'Upgrading to 2', 'What the upgrade does, what changes for you, and what to check afterwards.'],
    'file:CHANGELOG.md' => ['/docs/changelog/', 'What’s new', 'Every release, newest first.'],
];

$root = dirname(__DIR__, 2);
$sections = [];
foreach (array_slice(preg_split('/\n(?=## )/', (string) file_get_contents($root.'/README.md')) ?: [], 1) as $part) {
    [$heading, $body] = array_pad(explode("\n", $part, 2), 2, '');
    $sections[trim(substr($heading, 3))] = trim((string) preg_replace('/\n---\s*$/', '', trim($body)));
}

$sources = [];
foreach ($map as $key => [$path]) {
    if (str_starts_with($key, 'file:')) {
        $sources[$key] = trim((string) preg_replace('/^# .*\n/', '', (string) file_get_contents($root.'/'.substr($key, 5)), 1));
    } elseif (isset($sections[$key])) {
        $sources[$key] = $sections[$key];
    } else {
        fwrite(STDERR, "! README.md has no \"## {$key}\" section\n");
    }
}

// Where every heading of the README lives now, so a link between sections becomes a link between pages.
$anchors = ['upgrading-md' => '/docs/upgrading/', 'changelog-md' => '/docs/changelog/'];
foreach ($sources as $key => $markdown) {
    [$path] = $map[$key];
    if (! str_starts_with($key, 'file:')) {
        $anchors[slugify($key)] = $path;
        // GitHub drops "&" and keeps both hyphens around it: #people-roles--permissions.
        $anchors[trim((string) preg_replace('/\s/', '-', (string) preg_replace('/[^a-z0-9 -]/', '', strtolower($key))), '-')] = $path;
    }
    preg_match_all('/^#{2,4} (.+)$/m', $markdown, $titles);
    foreach ($titles[1] as $title) {
        $anchors[slugify($title)] ??= $path.'#'.slugify($title);
    }
}

$inline = static function (string $text) use ($anchors): string {
    $kept = [];
    $keep = static function (string $html) use (&$kept): string {
        $kept[] = $html;

        return "\x00".(count($kept) - 1)."\x00";
    };
    $text = (string) preg_replace_callback('/`([^`]+)`/', static fn (array $m): string => $keep('<code>'.e($m[1]).'</code>'), $text);
    $text = (string) preg_replace_callback('/<\/?(?:kbd|br)\b[^>]*>/', static fn (array $m): string => $keep($m[0]), $text);
    $text = e($text);
    $text = (string) preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m) use ($anchors): string {
        $to = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_starts_with($to, '#')) {
            $to = $anchors[substr($to, 1)] ?? $anchors[slugify(substr($to, 1))] ?? $to;
        } elseif (in_array($to, ['UPGRADING.md', 'CHANGELOG.md'], true)) {
            $to = $anchors[slugify($to)];
        } elseif (str_starts_with($to, 'README.md#')) {
            $to = $anchors[substr($to, 10)] ?? '/docs/';
        } elseif (! preg_match('~^(https?:|mailto:|/)~', $to)) {
            // Another file of the repository (LICENSE, tools/docs-site/README.md): on GitHub.
            $to = REPO.'/blob/main/'.$to;
        } elseif ($to === 'https://indiestats.web.ap.it/') {
            $to = '/';
        }

        return '<a href="'.e($to).'">'.$m[1].'</a>';
    }, $text);
    $text = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
    $text = (string) preg_replace('/(^|[\s(])\*([^*\s][^*]*)\*/', '$1<em>$2</em>', $text);

    return (string) preg_replace_callback('/\x00(\d+)\x00/', static fn (array $m): string => $kept[(int) $m[1]], $text);
};

$picture = static function (string $line): ?string {
    if (preg_match('/^!\[([^\]]*)\]\(docs\/img\/shots\/([a-z0-9-]+?)(?:-1080)?\.webp\)$/', trim($line), $m) === 1) {
        return shot($m[2], $m[1]);
    }
    if (preg_match('/^<img src="docs\/img\/shots\/([a-z0-9-]+?)(?:-1080)?\.webp" alt="([^"]*)"/', trim($line), $m) === 1) {
        return shot($m[1], $m[2], ['class' => 'narrow']);
    }

    return null;
};

$render = static function (string $markdown) use ($inline, $picture): string {
    $lines = explode("\n", $markdown);
    $count = count($lines);
    $html = [];
    $i = 0;
    $isItem = static fn (string $line): bool => preg_match('/^\s*([-*]|\d+\.) /', $line) === 1;
    $fence = static function () use (&$lines, &$i, $count): string {
        $lang = trim(substr(trim($lines[$i]), 3)) ?: 'text';
        $body = [];
        for ($i++; $i < $count && ! str_starts_with(trim($lines[$i]), '```'); $i++) {
            $body[] = $lines[$i];
        }
        $i++;

        return code(implode("\n", $body), ['env' => 'dotenv', 'sh' => 'bash', 'shell' => 'bash', '' => 'text'][$lang] ?? $lang);
    };
    $list = static function (int $indent) use (&$list, &$lines, &$i, $count, $inline, $isItem, $fence): string {
        $ordered = preg_match('/^\s*\d+\. /', $lines[$i]) === 1;
        $items = [];
        while ($i < $count) {
            if (preg_match('/^(\s*)([-*]|\d+\.) (.*)$/', $lines[$i], $m) !== 1 || strlen($m[1]) < $indent) {
                break;
            }
            if (strlen($m[1]) > $indent) {
                $items[count($items) - 1] .= $list(strlen($m[1]));

                continue;
            }
            $item = $inline($m[3]);
            $i++;
            // What follows an item, indented or after one empty line, belongs to it: more text, a code block.
            while ($i < $count) {
                $line = $lines[$i];
                $next = $lines[$i + 1] ?? '';
                if (str_starts_with(trim($line), '```') && ! $isItem($line)) {
                    $item .= $fence();
                } elseif (preg_match('/^\s{2,}\S/', $line) === 1 && ! $isItem($line)) {
                    $item .= ' '.$inline(trim($line));
                    $i++;
                } elseif ($line === '' && (str_starts_with(trim($next), '```') || (preg_match('/^\s{2,}\S/', $next) === 1 && ! $isItem($next)))) {
                    $i++;
                } else {
                    break;
                }
            }
            $items[] = $item;
            if (($lines[$i] ?? null) === '' && $isItem($lines[$i + 1] ?? '')) {
                $i++;
            }
        }
        $tag = $ordered ? 'ol' : 'ul';

        return "<{$tag}>".implode('', array_map(static fn (string $item): string => "<li>{$item}</li>", $items))."</{$tag}>";
    };

    while ($i < $count) {
        $line = $lines[$i];
        if (trim($line) === '' || preg_match('/^---+$/', trim($line)) === 1) {
            $i++;
        } elseif (str_starts_with($line, '```')) {
            $html[] = $fence();
        } elseif (preg_match('/^(#{2,4}) (.+)$/', $line, $m) === 1) {
            // The page title is the h1: "## " and "### " are its sections, "#### " their parts.
            $level = strlen($m[1]) === 4 ? 3 : 2;
            $title = (string) preg_replace('/\[([^\]]+)\]\([^)]+\)/', '$1', $m[2]);
            $html[] = "<h{$level}>".$inline($title)."</h{$level}>";
            $i++;
        } elseif (str_starts_with($line, '|') && preg_match('/^\|[\s:|-]+\|$/', trim($lines[$i + 1] ?? '')) === 1) {
            $cells = static fn (string $row): array => array_map(static fn (string $cell): string => $inline(trim($cell)), preg_split('/(?<!\\\\)\|/', trim(trim($row), '|')) ?: []);
            $head = $cells($line);
            $rows = [];
            for ($i += 2; $i < $count && str_starts_with($lines[$i], '|'); $i++) {
                $rows[] = $cells($lines[$i]);
            }
            // A table of pictures (the README's gallery) is a row of framed screenshots here.
            $html[] = table($head, $rows);
        } elseif ($isItem($line)) {
            preg_match('/^\s*/', $line, $m);
            $html[] = $list(strlen($m[0]));
        } elseif (str_starts_with($line, '>')) {
            $quote = [];
            for (; $i < $count && str_starts_with($lines[$i], '>'); $i++) {
                $quote[] = (string) preg_replace('/^> ?/', '', $lines[$i]);
            }
            $html[] = callout('<p>'.$inline(implode(' ', $quote)).'</p>');
        } elseif (($figure = $picture($line)) !== null) {
            $html[] = $figure;
            $i++;
        } else {
            $paragraph = [];
            for (; $i < $count && trim($lines[$i]) !== '' && preg_match('/^(```|#{2,4} |\||>|!\[|\s*([-*]|\d+\.) )/', $lines[$i]) !== 1; $i++) {
                $paragraph[] = trim($lines[$i]);
            }
            $html[] = '<p>'.$inline(implode(' ', $paragraph)).'</p>';
        }
    }

    return implode("\n", $html);
};

$section = [];
foreach (nav_sections() as $name => $paths) {
    foreach ($paths as $path) {
        $section[$path] = $name;
    }
}

$pages = [];
foreach ($sources as $key => $markdown) {
    [$path, $title, $lead] = $map[$key];
    $html = $render($markdown);
    $plain = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) preg_replace('/<(div class="code"|figure|table).*?<\/(div>\s*<\/div|figure|table)>/s', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $description = $lead !== null ? html_entity_decode(strip_tags($lead), ENT_QUOTES | ENT_HTML5, 'UTF-8') : mb_substr($plain, 0, 155).(mb_strlen($plain) > 155 ? '…' : '');
    $pages[] = [
        'path' => $path,
        'title' => $title,
        'description' => $description,
        'lead' => $lead,
        'file' => str_starts_with($key, 'file:') ? substr($key, 5) : 'README.md',
        'og' => ['title' => $title, 'kicker' => 'Docs · '.($section[$path] ?? 'IndieStats')],
        'body' => static function () use ($html, $path): void {
            if ($path === '/docs/') {
                echo cards([
                    ['/docs/installation/', 'Install it', 'Clone, set up, sign in: a few minutes on a server with PHP 8.6 (8.4 or newer).', 'terminal'],
                    ['/docs/tracking/', 'Track a site', 'Its allowed domains and one line of code on its pages.', 'code'],
                    ['/docs/statistics/', 'Read the numbers', 'The dashboard, nine tabs per site, periods, filters, real time.', 'activity'],
                    ['/docs/rest-api/', 'Integrate', 'Single sign-on for your team, a REST API for your scripts.', 'key'],
                ]);
            }
            echo $html;
        },
    ];
}

return $pages;

})();
