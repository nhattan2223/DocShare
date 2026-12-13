@extends('layouts.app')
@section('title', 'Thông báo')
@section('content')
@php
  $icons = ['signup_bonus'=>'bi-gift','document_approved'=>'bi-check-circle','document_rejected'=>'bi-x-circle','document_removed'=>'bi-slash-circle',
            'document_deleted'=>'bi-trash','document_updated'=>'bi-arrow-repeat','helpful_bonus'=>'bi-hand-thumbs-up','unlock_digest'=>'bi-unlock',
            'request_offer_received'=>'bi-inbox','offer_accepted'=>'bi-check2-circle','offer_rejected'=>'bi-x-octagon'];
@endphp
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Thông báo</h1>
  <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-primary rounded-pill btn-sm">Đánh dấu tất cả đã đọc</button></form>
</div>
<div class="list-group">
  @forelse ($items as $n)
    <div class="list-group-item d-flex gap-3 {{ $n->read_at ? '' : 'bg-primary-subtle' }}">
      <i class="bi {{ $icons[$n->type] ?? 'bi-bell' }} fs-4 text-primary"></i>
      <div class="flex-grow-1">
        <div class="{{ $n->read_at ? '' : 'fw-bold' }}">{{ $n->title }}</div>
        <div class="small text-body-secondary">{{ $n->message }}</div>
        @unless ($n->read_at)
          <form method="POST" action="{{ route('notifications.read', $n->id) }}" class="mt-1">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Đánh dấu đã đọc</button>
          </form>
        @endunless
      </div>
      <div class="small text-body-secondary text-nowrap">{{ $n->created_at->diffForHumans() }}</div>
    </div>
  @empty
    <div class="list-group-item text-body-secondary">Bạn chưa có thông báo nào.</div>
  @endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
