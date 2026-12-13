@extends('layouts.app')
@section('title', 'Tài liệu đã mở khóa')
@section('content')
<h1 class="h3 mb-3">Tài liệu đã mở khóa</h1>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Tài liệu</th><th>Ngày mở khóa</th><th>Điểm đã dùng</th></tr></thead>
  <tbody>
    @forelse ($unlocks as $unlock)
      <tr>
        <td>
          @if ($unlock->document->status === 'approved')
            <a href="{{ route('documents.show', $unlock->document) }}">{{ $unlock->document->title }}</a>
          @else
            {{ $unlock->document->title }} <span class="badge text-bg-secondary">Không còn khả dụng</span>
          @endif
        </td>
        <td>{{ $unlock->created_at->format('d/m/Y H:i') }}</td>
        <td>{{ number_format($unlock->points_spent) }}</td>
      </tr>
    @empty
      <tr><td colspan="3" class="text-body-secondary">Bạn chưa mở khóa tài liệu nào.</td></tr>
    @endforelse
  </tbody>
</table></div></div>
<div class="mt-3">{{ $unlocks->links() }}</div>
@endsection
