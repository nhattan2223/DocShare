<?php

return [
    'max_file_bytes'     => 20 * 1024 * 1024,   // 20 MB
    'daily_upload_limit' => 5,                  // J2/K1: tính theo ngày dương lịch, mọi trạng thái
    'max_collections'    => 20,                 // R2
    'max_collection_docs' => 200,
    'max_offers_per_request' => 5,          // T1: 5 file mỗi người cho mỗi yêu cầu, đếm cả file bị từ chối
    'request_min_hours'  => 1,              // S3
    'request_max_days'   => 30,
    'rejected_file_days' => 30,             // S6
    'zip_max_entries'    => 5000,
    'zip_max_unpacked'   => 200 * 1024 * 1024,  // chặn zip bomb
];
