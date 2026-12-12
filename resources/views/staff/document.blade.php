@extends('layouts.app')
@section('title', $doc->title)
@section('content')
@php
  $labels = ['pending'=>['Chờ duyệt','text-bg-warning'],'approved'=>['Đã duyệt','text-bg-success'],'rejected'=>['Bị từ chối','text-bg-danger'],'removed'=>['Đã bị gỡ','text-bg-dark']];
  $uni = $hints['university'] ?? null; $hcourse = $hints['course'] ?? null;
  $blocked = $doc->status === 'pending' && ($doc->university_id ? $doc->university?->status === 'inactive' : ($uni && $uni->status === 'inactive'));
@endphp
<div class="row g-4">
  <div class="col-lg-7">
    <h2 class="h5 mb-3">Xem trước</h2>
    @forelse ($previewUrls as $i => $url)
      <div class="card mb-3"><div class="card-body text-center p-2"><img src="{{ $url }}" class="img-fluid rounded" alt="Trang {{ $i + 1 }}" loading="lazy"></div></div>
    @empty
      <div class="alert alert-secondary">Chưa có ảnh xem trước (trạng thái: {{ $doc->preview_status }}). Bạn có thể tải file gốc để kiểm tra.</div>
    @endforelse
  </div>

  <div class="col-lg-5">
    <div class="card mb-3"><div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <h1 class="h5 fw-bold">{{ $doc->title }}</h1>
        <span class="badge {{ $labels[$doc->status][1] }}">{{ $labels[$doc->status][0] }}</span>
      </div>
      @if ($doc->description)<p class="text-body-secondary" style="white-space:pre-line">{{ $doc->description }}</p>@endif
      <dl class="row small mb-3">
        <dt class="col-4">Tác giả</dt><dd class="col-8">{{ $doc->author->name }} <span class="text-body-secondary">({{ $doc->author->email }})</span></dd>
        <dt class="col-4">Trường</dt><dd class="col-8">{{ $doc->university?->name ?? $doc->custom_university_name }}@unless($doc->university_id) <span class="text-body-secondary">(người dùng nhập)</span>@endunless</dd>
        <dt class="col-4">Học phần</dt><dd class="col-8">{{ $doc->course?->name ?? $doc->custom_course_name }}@unless($doc->course_id) <span class="text-body-secondary">(người dùng nhập)</span>@endunless</dd>
        @if ($doc->course?->subject)<dt class="col-4">Môn chung</dt><dd class="col-8">{{ $doc->course->subject->name }}</dd>@endif
        <dt class="col-4">File</dt><dd class="col-8">{{ $doc->original_name }} · {{ strtoupper($doc->extension) }} · {{ number_format($doc->file_size/1048576, 1) }} MB{{ $doc->page_count ? ' · '.$doc->page_count.' trang' : '' }}</dd>
        <dt class="col-4">Ngày gửi</dt><dd class="col-8">{{ $doc->created_at->format('d/m/Y H:i') }}</dd>
        @if ($doc->status === 'rejected')<dt class="col-4">Lý do từ chối</dt><dd class="col-8 text-danger">{{ $doc->reject_reason }}</dd>@endif
        @if ($doc->status === 'removed')<dt class="col-4">Lý do gỡ</dt><dd class="col-8 text-danger">{{ $doc->removed_reason }}</dd>@endif
      </dl>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary rounded-pill" href="{{ route($prefix.'.documents.download', $doc) }}"><i class="bi bi-download me-1"></i>Tải file gốc</a>
        @if ($isAdmin && $doc->status !== 'removed')
          <a class="btn btn-outline-secondary rounded-pill" href="{{ route('admin.documents.edit', $doc) }}"><i class="bi bi-pencil me-1"></i>Sửa tiêu đề/mô tả</a>
        @endif
      </div>
    </div></div>

    @if ($doc->status === 'pending')
      <div class="card mb-3"><div class="card-body p-4">
        <h2 class="h6 fw-bold">Duyệt tài liệu</h2>
        @if ($blocked)
          <div class="alert alert-warning">Trường đang ngừng hoạt động, chưa thể duyệt. Bạn vẫn có thể từ chối tài liệu.</div>
        @else
        <form method="POST" action="{{ route($prefix.'.documents.approve', $doc) }}">@csrf
          @unless ($doc->university_id)
            <div class="mb-2"><label class="form-label small mb-1">Tên trường (có thể chỉnh trước khi lưu)</label>
              <input name="university_name" value="{{ old('university_name', $doc->custom_university_name) }}" maxlength="191" class="form-control form-control-sm" required></div>
            @if ($uni)<div class="small text-success mb-2"><i class="bi bi-link-45deg"></i> Trùng với trường có sẵn: <strong>{{ $uni->name }}</strong>, sẽ gộp tự động.</div>
            @else<div class="mb-2"><label class="form-label small mb-1">Tên viết tắt (không bắt buộc, chỉ dùng khi tạo trường mới)</label>
              <input name="short_name" value="{{ old('short_name') }}" maxlength="30" class="form-control form-control-sm"></div>@endif
          @endunless
          <div class="mb-2"><label class="form-label small mb-1">Tên học phần (có thể chỉnh trước khi lưu)</label>
            <input name="course_name" value="{{ old('course_name', $doc->custom_course_name) }}" maxlength="191" class="form-control form-control-sm" required></div>
          @if ($hcourse)<div class="small text-success mb-2"><i class="bi bi-link-45deg"></i> Trùng với học phần có sẵn: <strong>{{ $hcourse->name }}</strong>, sẽ gộp tự động (không cần chọn môn chung).</div>@endif
          <div class="mb-3"><label class="form-label small mb-1">Môn học chung (bắt buộc nếu tạo học phần mới)</label>
            <select name="subject_id" class="form-select form-select-sm"><option value="">-- Chọn môn chung --</option>
              @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(old('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
          <button class="btn btn-primary rounded-pill px-4">Duyệt</button>
        </form>
        @endif
      </div></div>

      <div class="card mb-3"><div class="card-body p-4">
        <h2 class="h6 fw-bold">Từ chối</h2>
        <form method="POST" action="{{ route($prefix.'.documents.reject', $doc) }}">@csrf
          <textarea name="reason" rows="2" maxlength="500" class="form-control mb-2" placeholder="Lý do từ chối (bắt buộc, tối đa 500 ký tự)" required></textarea>
          <button class="btn btn-outline-danger rounded-pill px-4">Từ chối</button>
        </form>
      </div></div>
    @endif

    @if ($isAdmin)
      @if ($doc->status === 'approved')
        <div class="card mb-3"><div class="card-body p-4">
          <h2 class="h6 fw-bold">Gỡ tài liệu vi phạm</h2>
          <form method="POST" action="{{ route('admin.documents.remove', $doc) }}" onsubmit="return confirm('Gỡ tài liệu này? Tác giả bị thu hồi tối đa 2 điểm đăng bài.')">@csrf
            <textarea name="reason" rows="2" maxlength="500" class="form-control mb-2" placeholder="Lý do gỡ (bắt buộc)" required></textarea>
            <button class="btn btn-danger rounded-pill px-4">Gỡ tài liệu</button>
          </form>
        </div></div>
      @endif
      <div class="card mb-3"><div class="card-body p-4">
        <h2 class="h6 fw-bold">Xóa hẳn</h2>
        @if ($hasUnlocks)
          <p class="small text-body-secondary mb-0">Đã có người mở khóa tài liệu này nên không thể xóa hẳn, chỉ có thể gỡ.</p>
        @else
          <form method="POST" action="{{ route('admin.documents.destroy', $doc) }}" onsubmit="return confirm('Xóa hẳn tài liệu và file? Không thể hoàn tác.')">@csrf @method('DELETE')
            <button class="btn btn-outline-danger rounded-pill px-4"><i class="bi bi-trash me-1"></i>Xóa hẳn</button></form>
        @endif
      </div></div>
    @endif
  </div>
</div>

@if ($isAdmin && $reviews)
<div id="reviews" class="mt-4">
  <h2 class="h5 fw-bold mb-3">Nhận xét ({{ $reviews->total() }})</h2>
  @forelse ($reviews as $rv)
    <div class="card mb-2"><div class="card-body py-3 d-flex justify-content-between gap-3">
      <div><strong>{{ $rv->user->name }}</strong>
        <span class="badge {{ $rv->is_helpful ? 'text-bg-success' : 'text-bg-danger' }} ms-2">{{ $rv->is_helpful ? 'Hữu ích' : 'Không hữu ích' }}</span>
        <div class="mt-1" style="white-space:pre-line">{{ $rv->review_text }}</div></div>
      <form method="POST" action="{{ route('admin.ratings.destroy', $rv) }}" onsubmit="return confirm('Xóa nhận xét này?')">@csrf @method('DELETE')
        <button class="btn btn-sm btn-outline-danger" title="Xóa nhận xét"><i class="bi bi-trash"></i></button></form>
    </div></div>
  @empty
    <p class="text-body-secondary">Chưa có nhận xét nào.</p>
  @endforelse
  <div class="mt-3">{{ $reviews->links() }}</div>
</div>
@endif
@endsection
