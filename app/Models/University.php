<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    protected $fillable = ['name', 'short_name', 'status'];

    public function courses()   { return $this->hasMany(Course::class); }
    public function documents() { return $this->hasMany(Document::class); }
    public function users()     { return $this->hasMany(User::class); }   // Manager

    public function scopeActive($q) { return $q->where('status', 'active'); }
}
