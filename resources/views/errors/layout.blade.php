@props(['code', 'title', 'headline', 'lead', 'icon' => 'compass'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="color-scheme" content="light dark">
        <title>{{ $title }} · {{ config('app.name') }}</title>
        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('appearance') || 'system';
                    var dark = saved === 'dark' || (saved === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                } catch (e) {}
            })();
        </script>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased">
        <main class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-muted/40 px-6 py-16">
            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-80 bg-[radial-gradient(60%_100%_at_50%_0%,color-mix(in_oklch,var(--brand)_16%,transparent),transparent)]"></div>
            <div class="relative flex max-w-lg flex-col items-center text-center">
                <a href="{{ route('home') }}" class="mb-10 flex items-center gap-2.5 text-lg font-semibold tracking-tight">
                    <svg viewBox="0 0 32 32" aria-hidden="true" class="size-9"><rect width="32" height="32" rx="7" fill="#0C1929"/><path d="M7.5 21.5 L12.5 14.5 L17 18.5 L24.5 9.5" stroke="#2DD4BF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/><circle cx="24.5" cy="9.5" r="1.6" fill="#2DD4BF"/></svg>
                    {{ config('app.name') }}
                </a>
                <p class="mb-4 inline-flex items-center gap-2 rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                    <span class="font-mono font-semibold text-brand">{{ $code }}</span>
                    <span aria-hidden="true">·</span>
                    {{ $title }}
                </p>
                <h1 class="mb-3 text-3xl font-semibold tracking-tight text-balance">{{ $headline }}</h1>
                <p class="mb-8 text-base leading-relaxed text-muted-foreground text-pretty">{{ $lead }}</p>
                {{ $slot }}
                <div class="flex flex-wrap items-center justify-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90">{{ __('Dashboard') }}</a>
                    @else
                        <a href="{{ route('home') }}" class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90">{{ __('Error 429: home') }}</a>
                    @endauth
                    <button type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ route('home') }}')" class="inline-flex h-9 items-center rounded-md border bg-background px-4 text-sm font-medium hover:bg-accent">{{ __('Error 429: back') }}</button>
                </div>
            </div>
        </main>
    </body>
</html>
