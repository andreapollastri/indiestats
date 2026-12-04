<?php

return [

    /*
     * The interface is rendered in the browser only: nothing to run next to PHP on the server.
     */
    'ssr' => [
        'enabled' => false,
    ],

    'pages' => [
        // In tests, rendering a page whose component file does not exist is a failure.
        'ensure_pages_exist' => env('APP_ENV') === 'testing',
        'paths' => [resource_path('js/pages')],
        'extensions' => ['tsx'],
    ],

    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [resource_path('js/pages')],
        'page_extensions' => ['tsx'],
    ],

    'history' => [
        'encrypt' => false,
    ],

];
