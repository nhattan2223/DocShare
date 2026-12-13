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

  <div class="mb-3">
    <label for="university-name" class="form-label">Trường</label>
    <input id="university-name" name="university_name" list="university-options" class="form-control"
      value="{{ old('university_name') }}" placeholder="Chọn hoặc nhập tên trường" maxlength="191" required>
    <datalist id="university-options">
      @foreach ($universities as $university)
        <option value="{{ $university->name }}" data-courses="{{ route('ajax.courses', $university) }}"></option>
      @endforeach
    </datalist>
  </div>
  <div class="mb-3">
    <label for="course-name" class="form-label">Học phần</label>
    <input id="course-name" name="course_name" list="course-options" class="form-control"
      value="{{ old('course_name') }}" placeholder="Chọn hoặc nhập tên học phần" maxlength="191" required>
    <datalist id="course-options"></datalist>
    <div id="course-status" class="form-text" role="status"></div>
  </div>

  <div class="mb-3"><label class="form-label">File (PDF, DOCX, PPTX, tối đa 20 MB)</label>
    <input type="file" name="file" accept=".pdf,.docx,.pptx" class="form-control" required></div>
  <p class="text-body-secondary small">Mỗi ngày bạn đăng tối đa {{ config('docshare.daily_upload_limit') }} tài liệu.</p>
  <button class="btn btn-primary rounded-pill px-4">Đăng tài liệu</button>
</form></div></div>
@endsection

@push('scripts')
<script>
const university = document.getElementById('university-name');
const course = document.getElementById('course-name');
const options = document.getElementById('course-options');
const status = document.getElementById('course-status');
const normalize = value => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase('vi');
const courseUrls = new Map(Array.from(university.list.options, option => [normalize(option.value), option.dataset.courses]));
let activeRequest;
let previousSchool = normalize(university.value);

async function loadCourses() {
  activeRequest?.abort();
  options.replaceChildren();
  status.textContent = '';
  const url = courseUrls.get(normalize(university.value));
  if (!url) return;

  const request = new AbortController();
  activeRequest = request;
  try {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
    if (!response.ok) throw new Error();
    const courses = await response.json();
    if (request.signal.aborted) return;
    for (const item of courses) {
      const option = document.createElement('option');
      option.value = item.name;
      if (item.code) option.label = item.code + ' · ' + item.name;
      options.appendChild(option);
    }
  } catch (error) {
    if (!request.signal.aborted) status.textContent = 'Chưa tải được danh sách. Bạn vẫn có thể nhập tên học phần.';
  }
}

university.addEventListener('input', () => {
  const school = normalize(university.value);
  if (school === previousSchool) return;
  previousSchool = school;
  course.value = '';
  loadCourses();
});
loadCourses();
</script>
@endpush
