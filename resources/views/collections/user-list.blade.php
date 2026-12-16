@extends('layouts.app')
@section('title', 'Bộ sưu tập của '.$owner->name)
@section('content')
<h1 class="h3 mb-3">Bộ sưu tập công khai của {{ $owner->name }}</h1>
<div class="row g-3 row-cols-1 row-cols-md-2 row-cols-xl-3">
  @forelse ($items as $c)
  <div class="col">
    <x-collection-card :collection="$c" :url="route('collections.public', $c->share_token)" :count="$c->approved_count" />
  </div>
  @empty
  <div class="col-12 text-body-secondary">Người dùng này chưa có bộ sưu tập công khai nào.</div>
  @endforelse
</div>
@endsection
