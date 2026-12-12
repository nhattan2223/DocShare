@extends('layouts.app')
@section('title', 'Tạo yêu cầu tài liệu')
@section('content')
<h1 class="h3 mb-3">Tạo yêu cầu tài liệu</h1>
<div class="card" style="max-width:720px"><div class="card-body p-4">
<form method="POST" action="{{ route('requests.store') }}">@csrf
  <div class="mb-3"><label class="form-label">Tiêu đề</label><input name="title" value="{{ old('title') }}" maxlength="255" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mô tả (tối đa 2.000 ký tự)</label><textarea name="description" rows="4" maxlength="2000" class="form-control">{{ old('description') }}</textarea></div>
  <div class="row g-3 mb-3">
    <div class="col-md-5"><label class="form-label">Điểm thưởng (1 đến 10)</label>
      <input type="number" name="reward_points" min="1" max="10" value="{{ old('reward_points', 5) }}" class="form-control" required>
      <div class="form-text">Điểm do hệ thống cấp cho người gửi file được chấp nhận. Bạn không bị trừ điểm.</div></div>
    <div class="col-md-7"><label class="form-label">Thời hạn (từ {{ config('docshare.request_min_hours') }} giờ đến {{ config('docshare.request_max_days') }} ngày)</label>
      <input type="datetime-local" name="expires_at" value="{{ old('expires_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}" class="form-control" required></div>
  </div>
  <button class="btn btn-primary rounded-pill px-4">Tạo yêu cầu</button>
  <a class="btn btn-link" href="{{ route('requests.index') }}">Hủy</a>
</form></div></div>
@endsection
