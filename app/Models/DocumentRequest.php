<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function user()   { return $this->belongsTo(User::class); }
    public function offers() { return $this->hasMany(RequestOffer::class, 'request_id'); }

    /** Đang mở thật sự: tự kiểm tra expires_at, không chỉ tin status (Scheduler có thể trễ) */
    public function isOpenNow(): bool
    {
        return $this->status === 'open' && $this->expires_at->isFuture();
    }
}
