<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['university_id', 'subject_id', 'code', 'name', 'status'];

    public function university() { return $this->belongsTo(University::class); }
    public function subject()    { return $this->belongsTo(Subject::class); }
    public function documents()  { return $this->hasMany(Document::class); }

    public function scopeActive($q) { return $q->where('courses.status', 'active'); }

    /** Học phần chọn được khi ĐĂNG tài liệu mới: học phần active và trường active */
    public function scopeSelectable($q)
    {
        return $q->where('courses.status', 'active')
                 ->whereHas('university', fn ($u) => $u->where('status', 'active'));
    }
}
