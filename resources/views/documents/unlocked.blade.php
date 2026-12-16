@extends('layouts.app')
@section('title', 'Tài liệu đã mở khóa')
@section('content')
<h1 class="h3 mb-3">Tài liệu đã mở khóa</h1>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($unlocks as $unlock)
    <div class="col">
      <x-doc-card :d="$unlock->document" :available="$unlock->document->status === 'approved'">
        @if ($unlock->document->status !== 'approved')
          <span class="badge text-bg-secondary mb-2">Không còn khả dụng</span>
        @endif
        <div>Ngày mở khóa · {{ $unlock->created_at->format('d/m/Y H:i') }}</div>
        <div>Điểm đã dùng · {{ number_format($unlock->points_spent) }}</div>
      </x-doc-card>
    </div>
  @empty
    <p class="w-100 text-body-secondary">Bạn chưa mở khóa tài liệu nào.</p>
  @endforelse
</div>
<div class="mt-3">{{ $unlocks->links() }}</div>
@endsection
