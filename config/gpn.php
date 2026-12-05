<?php

return [
    'transaction_ttl_hours' => (int) env('GPN_TRX_TTL_HOURS', 24),
    'default_commission' => '20.00',
    'media_disk' => env('GPN_MEDIA_DISK') ?: (
        ($disk = env('FILESYSTEM_DISK', 'public')) === 'local' ? 'public' : $disk
    ),
    'download_url_ttl_minutes' => (int) env('GPN_DOWNLOAD_URL_TTL', 15),
    'cron_secret' => env('CRON_SECRET'),
];
