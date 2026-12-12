<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Chỉ ĐỌC từ VIEW v_pending_documents (hàng chờ duyệt). Mọi thao tác ghi đi qua model Document. */
class PendingDocument extends Model
{
    protected $table = 'v_pending_documents';
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public function author()     { return $this->belongsTo(User::class, 'user_id'); }
    public function university() { return $this->belongsTo(University::class); }
}
