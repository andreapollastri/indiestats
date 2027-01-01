<?php

/**
 * The installation, step by step, for the terminal player of the home page:
 * what you type and what it prints. Steps: ['c' => command] typed, ['o' => line | [[text, class], …]] printed,
 * ['bar' => label, 'ms' => …] a progress bar, ['wait' => ms].
 */

return [
    [
        'label' => 'Clone',
        'text' => 'Get the code, on a server with PHP 8.6 (8.4 or newer) and Composer.',
        'title' => 'indiestats — clone',
        'script' => [
            ['c' => 'git clone https://github.com/andreapollastri/indiestats.git && cd indiestats'],
            ['o' => "Cloning into 'indiestats'…", 'd' => 300],
            ['o' => [['Receiving objects: 100%', 'dim'], [' done.', 'ok']], 'd' => 500],
        ],
    ],
    [
        'label' => 'Set up',
        'text' => 'Dependencies, the interface, <code>.env</code>, the key and the database, in one command.',
        'title' => 'indiestats — set up',
        'script' => [
            ['c' => 'composer run setup'],
            ['bar' => 'Installing dependencies from lock file', 'ms' => 1200],
            ['o' => [['✓', 'ok'], ' vite build — built in 2.1s'], 'd' => 300],
            ['o' => [['INFO', 'ok'], ' Application key set successfully.'], 'd' => 300],
            ['bar' => 'Running migrations', 'ms' => 900],
        ],
    ],
    [
        'label' => 'Sign in',
        'text' => 'The first administrator, then the browser. Change the password at once.',
        'title' => 'indiestats — first administrator',
        'script' => [
            ['c' => 'php artisan db:seed'],
            ['o' => [['INFO', 'ok'], ' Seeding database.'], 'd' => 300],
            ['o' => [['Login: ', 'dim'], ['admin@users.test', 'key'], [' / ', 'dim'], ['password', 'key']], 'd' => 300],
            ['c' => 'php artisan serve'],
            ['o' => [['INFO', 'ok'], ' Server running on [http://127.0.0.1:8000].'], 'd' => 400],
        ],
    ],
    [
        'label' => 'Try the demo',
        'text' => 'Five sites, a year of traffic, campaigns, goals and live visitors. Optional.',
        'title' => 'indiestats — demo data',
        'script' => [
            ['c' => 'php artisan migrate:fresh --seed --seeder=DemoDataSeeder'],
            ['bar' => 'Five sites, a year of pageviews, events and goals', 'ms' => 1600],
            ['o' => [['  ≈ 230,000 pageviews · campaigns · crawlers · a team of five', 'dim']], 'd' => 200],
            ['c' => 'php artisan db:seed --class=DemoLiveTrafficSeeder'],
            ['o' => [['✓', 'ok'], ' Visitors on every site in the last 30 minutes'], 'd' => 300],
        ],
    ],
    [
        'label' => 'Run it',
        'text' => 'A worker for the exports, one cron entry for the scheduler. Then paste the snippet.',
        'title' => 'indiestats — run',
        'script' => [
            ['c' => 'php artisan queue:work --sleep=3 --tries=3'],
            ['o' => [['INFO', 'ok'], ' Processing jobs from the [default] queue.'], 'd' => 400],
            ['c' => 'crontab -e', 'p' => '~$'],
            ['o' => [['* * * * * cd /path-to-indiestats && php artisan schedule:run >> /dev/null 2>&1', 'key']], 'd' => 300],
            ['o' => [['✓', 'ok'], ' Retention, GeoIP downloads, backups and nightly updates run from here.'], 'd' => 300],
        ],
    ],
];
