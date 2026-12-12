<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentRating extends Model
{
    protected $guarded = [];
    protected $casts = ['is_helpful' => 'boolean'];

    public function user()     { return $this->belongsTo(User::class); }
    public function document() { return $this->belongsTo(Document::class); }
}
