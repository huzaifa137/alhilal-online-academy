<?php

return [

    /*
    | Largest single file a teacher can upload (lesson video/audio/PDF,
    | lesson resources and study-material PDFs), in megabytes.
    |
    | This one number drives the Laravel validation rules, the browser-side
    | checks and the "Max ..MB" labels. Raise it in .env with UPLOAD_MAX_MB.
    | PHP and the web server must allow at least this much too — see
    | public/.user.ini and public/.htaccess.
    */
    'max_mb' => (int) env('UPLOAD_MAX_MB', 100),

    // The same limit in kilobytes, the unit Laravel's "max:" file rule uses.
    'max_kb' => (int) env('UPLOAD_MAX_MB', 100) * 1024,
];
