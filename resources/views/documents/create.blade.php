@extends('layouts.app')
@section('title', 'Đăng tài liệu')
@section('content')
<h1 class="h3 mb-3">Đăng tài liệu</h1>
<div class="card" style="max-width:760px"><div class="card-body p-4">
<form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">@csrf
  <div class="mb-3"><label class="form-label">Tiêu đề</label>
    <input name="title" value="{{ old('title') }}" maxlength="255" class="form-control" required></div>
  <div class="mb-3"><label class="form-label">Mô tả (không bắt buộc, tối đa 2.000 ký tự)</label>
    <textarea name="description" rows="3" maxlength="2000" class="form-control">{{ old('description') }}</textarea></div>

  @foreach (['university' => 'Trường', 'course' => 'Học phần'] as $key => $label)
    <div id="{{ $key }}-picker" class="mb-3" data-label="{{ mb_strtolower($label) }}">
      <label for="{{ $key }}-input" class="form-label">{{ $label }}</label>
      <div class="position-relative">
        <input id="{{ $key }}-input" class="form-select" role="combobox" aria-autocomplete="list"
          aria-expanded="false" aria-controls="{{ $key }}-options" autocomplete="off" required
          placeholder="Tìm {{ mb_strtolower($label) }}" @disabled($key === 'course')>
        <div id="{{ $key }}-options" role="listbox" aria-label="{{ $label }}"
          class="dropdown-menu w-100 overflow-auto" style="max-height:16rem"></div>
      </div>
      <input type="hidden" name="{{ $key }}_name" value="{{ old($key.'_name') }}">
      <input type="hidden" name="{{ $key }}_custom" value="{{ old($key.'_custom', '0') }}">
      <button type="button" class="btn btn-link btn-sm px-0" hidden>Chọn lại từ danh sách</button>
    </div>
  @endforeach
  <div id="course-status" class="form-text" role="status"></div>

  <div class="mb-3"><label class="form-label">File (PDF, DOCX, PPTX, tối đa 20 MB)</label>
    <input type="file" name="file" accept=".pdf,.docx,.pptx" class="form-control" required></div>
  <p class="text-body-secondary small">Mỗi ngày bạn đăng tối đa {{ config('docshare.daily_upload_limit') }} tài liệu.</p>
  <button class="btn btn-primary rounded-pill px-4">Đăng tài liệu</button>
</form></div></div>
@endsection

@push('scripts')
<script>
window.uploadSchools = {{ Illuminate\Support\Js::from($universities->map(fn ($u) => ['name' => $u->name, 'url' => route('ajax.courses', $u)])) }};
</script>
<script src="{{ asset('js/upload-pickers.js') }}"></script>
@endpush
