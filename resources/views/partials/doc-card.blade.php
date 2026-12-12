@php
  $icon = ['pdf'=>'bi-file-earmark-pdf','docx'=>'bi-file-earmark-word','pptx'=>'bi-file-earmark-slides'][$d->extension] ?? 'bi-file-earmark';
  $thumb = $d->firstPreview ? app(\App\Services\StorageService::class)->publicUrl(config('supabase.bucket_public'), $d->firstPreview->image_path) : null;
@endphp
<a href="{{ route('documents.show', $d) }}" class="card doc-card text-decoration-none text-body h-100"><div class="card-body">
  <div class="thumb">@if ($thumb)<img src="{{ $thumb }}" alt="" loading="lazy">@else<i class="bi {{ $icon }} display-3 text-primary"></i>@endif</div>
  <h3 class="h6 fw-bold mt-3 mb-2 text-truncate" title="{{ $d->title }}">{{ $d->title }}</h3>
  <div class="d-flex gap-3 small text-body-secondary">
    <span><i class="bi bi-file-earmark me-1"></i>{{ $d->page_count ? $d->page_count.' trang' : strtoupper($d->extension) }}</span>
    <span class="text-truncate">{{ $d->course?->name }}</span>
  </div>
</div></a>
