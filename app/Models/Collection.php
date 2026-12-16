<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Collection extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'visibility', 'share_token'];

    public function user() { return $this->belongsTo(User::class); }

    public function documents()
    {
        return $this->belongsToMany(Document::class, 'collection_documents')->withPivot('created_at');
    }

    public function isPublic(): bool { return $this->visibility === 'public'; }

    public function coverDocuments()
    {
        return $this->documents()->orderByPivot('created_at', 'desc')->orderByDesc('documents.id')->limit(1);
    }
}
