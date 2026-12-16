@props(['collection', 'url', 'count'])
@php $cover = $collection->coverDocuments->first(); @endphp
<article class="card doc-card h-100">
  <div class="card-body position-relative">
    <div class="position-relative">
      <x-book-cover :document="$cover" :available="$cover?->status === 'approved'" />
      <span class="badge position-absolute top-0 end-0 m-2 {{ $collection->isPublic() ? 'text-bg-success' : 'text-bg-secondary' }}">
        {{ $collection->isPublic() ? 'Công khai' : 'Riêng tư' }}
      </span>
    </div>
    <h2 class="h5 fw-bold mt-3">
      <a href="{{ $url }}" class="stretched-link text-reset text-decoration-none">{{ $collection->name }}</a>
    </h2>
    @if ($collection->description)<p class="text-body-secondary small mb-2">{{ $collection->description }}</p>@endif
    <div class="small text-body-secondary"><i class="bi bi-files me-1"></i>{{ $count }} tài liệu</div>
  </div>
</article>
