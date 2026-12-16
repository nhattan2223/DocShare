@props(['d', 'available' => true])
<article class="card doc-card h-100">
<div class="card-body position-relative">
  <x-book-cover :document="$d" :available="$available" />
  <h3 class="book-title h6 fw-bold mt-3 mb-2" title="{{ $d->title }}">
    @if ($available)
      <a href="{{ route('documents.show', $d) }}" class="stretched-link text-reset text-decoration-none">{{ $d->title }}</a>
    @else
      {{ $d->title }}
    @endif
  </h3>
  <div class="d-flex gap-3 small text-body-secondary">
    <span><i class="bi bi-file-earmark me-1"></i>{{ $d->page_count ? $d->page_count.' trang' : strtoupper($d->extension) }}</span>
    <span class="text-truncate">{{ $d->course?->name ?? $d->custom_course_name }}</span>
  </div>
</div>
@if ($slot->isNotEmpty())
  <div class="card-footer book-details small">{{ $slot }}</div>
@endif
</article>
