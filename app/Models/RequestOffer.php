<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestOffer extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['decided_at' => 'datetime', 'created_at' => 'datetime'];

    public function request() { return $this->belongsTo(DocumentRequest::class, 'request_id'); }
    public function user()    { return $this->belongsTo(User::class); }

    public function hasFile(): bool { return $this->file_path !== ''; }   // '' = file đã được dọn sau 30 ngày

    public function canPreview(): bool
    {
        return $this->status === 'pending' && $this->hasFile() && $this->request->isOpenNow();
    }
}
