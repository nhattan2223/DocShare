<?php

return [
    'url'            => env('SUPABASE_URL'),
    'service_key'    => env('SUPABASE_SERVICE_KEY'),   // chỉ ở server
    'bucket_private' => env('SUPABASE_BUCKET_PRIVATE', 'documents'),
    'bucket_public'  => env('SUPABASE_BUCKET_PUBLIC', 'previews'),
];
