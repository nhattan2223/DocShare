<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unlock extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
