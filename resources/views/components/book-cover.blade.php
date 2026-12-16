@props(['document', 'available' => true])
@php
  $icon = ['pdf'=>'bi-file-earmark-pdf','docx'=>'bi-file-earmark-word','pptx'=>'bi-file-earmark-slides'][$document?->extension] ?? 'bi-file-earmark';
  $thumb = $available && $document?->firstPreview ? app(\App\Services\StorageService::class)->publicUrl(config('supabase.bucket_public'), $document->firstPreview->image_path) : null;
@endphp
  <div class="thumb" aria-hidden="true">
    <div class="book-cover">
      @if ($thumb)
        <img src="{{ $thumb }}" alt="" loading="lazy">
      @elseif ($document)
        <i class="bi {{ $icon }} fs-3"></i>
        <span class="small fw-semibold">{{ strtoupper($document->extension) }}</span>
      @else
        <i class="bi bi-collection fs-3"></i>
      @endif
    </div>
  </div>
