@php
    $retrySeconds = null;
    if (isset($exception) && is_object($exception) && method_exists($exception, 'getHeaders')) {
        $headers = $exception->getHeaders();
        $retrySeconds = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null;
    }
@endphp
<x-errors::layout code="429" :title="__('Error 429: page title')" :headline="__('Error 429: headline')" :lead="__('Error 429: lead')">
    @if ($retrySeconds !== null && $retrySeconds > 0)
        <p class="-mt-4 mb-8 font-mono text-sm text-muted-foreground">{{ __('Error 429: retry in', ['seconds' => $retrySeconds]) }}</p>
    @endif
</x-errors::layout>
