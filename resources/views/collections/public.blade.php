@extends('layouts.app')
@section('title', $c->name)
@section('content')
<div class="hero mb-4">
  <h1 class="fw-bold mb-2">{{ $c->name }}</h1>
  @if ($c->description)<p class="mb-2">{{ $c->description }}</p>@endif
  <div class="small">Bộ sưu tập của <a href="{{ route('users.collections', $c->user_id) }}">{{ $c->user->name }}</a></div>
</div>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($docs as $d)<div class="col">@include('partials.doc-card')</div>
  @empty<div class="col-12 text-body-secondary">Bộ sưu tập chưa có tài liệu nào.</div>@endforelse
</div>
<div class="mt-4">{{ $docs->links() }}</div>
@endsection
