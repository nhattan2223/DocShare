@extends('layouts.app')
@section('title', 'Lịch sử điểm')
@section('content')
<h1 class="h3 mb-3">Lịch sử điểm · {{ number_format($user->balance) }} điểm</h1>
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
  <thead><tr><th>Thời gian</th><th>Nội dung</th><th>Điểm</th><th>Số dư sau</th></tr></thead>
  @forelse ($transactions as $t)
    <tr><td>{{ $t->created_at->format('d/m/Y H:i') }}</td><td>{{ $t->note ?? $t->type }}</td>
      <td class="fw-semibold {{ $t->amount >= 0 ? 'text-success' : 'text-danger' }}">{{ $t->amount > 0 ? '+' : '' }}{{ $t->amount }}</td>
      <td>{{ number_format($t->balance_after) }}</td></tr>
  @empty
    <tr><td colspan="4" class="text-body-secondary">Chưa có giao dịch nào.</td></tr>
  @endforelse
</table></div></div>
<div class="mt-3">{{ $transactions->links() }}</div>
@endsection
