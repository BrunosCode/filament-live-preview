<?php

return [

    /*
     * The cache store that keeps the drafts, and for how many minutes after
     * the last change. Null uses the default store.
     */
    'cache' => [
        'store' => null,
        'ttl' => 120,
    ],

    /*
     * The languages of the preview window, as locale => label. With fewer than
     * two, the window has no language switch.
     */
    'locales' => [],

    /*
     * How long to wait, in milliseconds, after the last change before the
     * preview is updated.
     */
    'debounce' => 500,

];
