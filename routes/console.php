<?php

use Illuminate\Support\Facades\Schedule;

// Các lịch được kích hoạt bởi GitHub Actions mỗi 5 phút qua /_cron/{token}; mọi job đều idempotent
Schedule::command('requests:expire')->everyFiveMinutes();
Schedule::job(new \App\Jobs\SendUnlockDigestJob)->everyFiveMinutes();
Schedule::command('users:purge-unverified')->daily();
Schedule::command('notifications:purge')->daily();
Schedule::command('offers:purge-rejected-files')->daily();
