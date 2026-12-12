@extends('layouts.app')
@section('title', 'Trang cá nhân')
@section('content')
<div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-4 p-4">
  <div class="avatar" style="width:84px;height:84px;font-size:2.2rem">{{ mb_strtoupper(mb_substr($user->name,0,1)) }}</div>
  <div class="flex-grow-1"><h1 class="h3 mb-1">{{ $user->name }}</h1><div class="text-body-secondary">{{ $user->email }}</div></div>
  <div class="text-end"><div class="text-body-secondary">Số điểm hiện có</div><div class="stat-num">{{ number_format($user->balance) }}</div></div>
</div></div>

<h2 id="history" class="h4 fw-bold mb-3">Lịch sử điểm</h2>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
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
