<?php

return [

    /*
     * An API key from CallRail (Settings → API Keys). It is sent only in the Authorization header.
     */
    'api_key' => env('CALLRAIL_API_KEY'),

    /*
     * The account id, as in https://app.callrail.com/a/<account_id>/...
     */
    'account_id' => env('CALLRAIL_ACCOUNT_ID'),

    'base_url' => env('CALLRAIL_BASE_URL', 'https://api.callrail.com/v3'),

    /*
     * Seconds to wait for each request.
     */
    'timeout' => 30,

    /*
     * Records per page when listing; CallRail allows up to 250.
     */
    'per_page' => 250,

    /*
     * A page of charts about your calls. Off until you turn it on, and only for signed-in users
     * by default: it shows callers' sources and call counts.
     */
    'page' => [
        'enabled' => env('CALLRAIL_PAGE', false),
        'prefix' => 'callrail',
        'middleware' => ['web', 'auth'],

        // CallRail allows 1,000 requests an hour, so the page keeps its answers for a while.
        'cache_minutes' => 15,

        // Where Chart.js loads from. Point it at your own copy if your Content-Security-Policy blocks the CDN.
        'chart_js' => 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    ],

];
