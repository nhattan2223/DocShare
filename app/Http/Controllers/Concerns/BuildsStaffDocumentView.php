<?php

namespace App\Http\Controllers\Concerns;

use App\Models\{Document, DocumentRating, Subject, Unlock};
use App\Services\{DocumentReviewService, StorageService};

trait BuildsStaffDocumentView
{
    protected function detail(Document $doc, string $prefix): array
    {
        $doc->load(['author:id,name,email', 'university:id,name,short_name,status', 'course.subject:id,name', 'previews']);
        $isAdmin = $prefix === 'admin';
        $storage = app(StorageService::class);

        return [
            'doc' => $doc, 'prefix' => $prefix, 'isAdmin' => $isAdmin,
            'previewUrls' => $doc->previews->map(fn ($p) => $storage->publicUrl(config('supabase.bucket_public'), $p->image_path)),
            'hints' => $doc->status === 'pending' ? app(DocumentReviewService::class)->hints($doc) : null,
            'subjects' => $doc->status === 'pending' ? Subject::orderBy('name')->get(['id', 'name']) : collect(),
            'hasUnlocks' => $isAdmin && Unlock::where('document_id', $doc->id)->exists(),
            'reviews' => $isAdmin
                ? DocumentRating::with('user:id,name')->where('document_id', $doc->id)->whereNotNull('review_text')
                    ->latest('updated_at')->paginate(10, ['*'], 'reviews')->fragment('reviews')
                : null,
        ];
    }
}
