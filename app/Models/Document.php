<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime', 'reviewed_at' => 'datetime', 'removed_at' => 'datetime',
            'quality_score' => 'decimal:2',
        ];
    }

    public function author()     { return $this->belongsTo(User::class, 'user_id'); }
    public function university() { return $this->belongsTo(University::class); }
    public function course()     { return $this->belongsTo(Course::class); }

    public function previews()     { return $this->hasMany(DocumentPreview::class)->orderBy('page_number'); }
    public function firstPreview() { return $this->hasOne(DocumentPreview::class)->where('page_number', 1); }

    public function scopeApproved($q) { return $q->where('status', 'approved'); }

    /** D2: chỉ tài liệu pending và approved mới chặn trùng file */
    public function scopeDuplicateHash($q, string $hash)
    {
        return $q->where('file_hash', $hash)->whereIn('status', ['pending', 'approved']);
    }
}
