@extends('layouts.app')
@section('title', 'Thư viện tài liệu')
@section('content')
@php($filtersOpen = request()->filled('university_id') || request()->filled('course_id') || request('sort') === 'newest')
<div class="hero library-hero text-center mb-4">
  <h1 class="fw-bold mb-3">Bạn muốn học gì <span class="text-primary">hôm nay?</span></h1>
  <form action="{{ route('documents.index') }}" method="GET" class="library-search-form mx-auto">
    <div class="library-search bg-body border d-flex align-items-center mx-auto p-2">
      <i class="bi bi-search text-body-secondary mx-2 d-none d-sm-inline" aria-hidden="true"></i>
      <input type="search" name="q" value="{{ request('q') }}" aria-label="Tìm tài liệu hoặc học phần" class="form-control border-0 shadow-none bg-transparent" placeholder="Tìm tài liệu hoặc học phần" maxlength="100">
      <button type="button" class="btn btn-light rounded-3 me-2" data-bs-toggle="collapse" data-bs-target="#library-filters" aria-controls="library-filters" aria-expanded="{{ $filtersOpen ? 'true' : 'false' }}" aria-label="Bộ lọc tài liệu" title="Bộ lọc tài liệu"><i class="bi bi-funnel" aria-hidden="true"></i></button>
      <button class="btn btn-primary rounded-3 text-nowrap px-3">Tìm kiếm</button>
    </div>
    <div id="library-filters" class="collapse {{ $filtersOpen ? 'show' : '' }}">
      <div class="card card-body mt-2 text-start">
        <div class="row g-3">
          <div class="col-md-4">
            <label for="university_id" class="form-label">Trường</label>
            <select name="university_id" id="university_id" class="form-select">
              <option value="">Mọi trường</option>
              @foreach ($universities as $u)
                <option value="{{ $u->id }}" @selected(request('university_id') == $u->id)>{{ $u->short_name ?? $u->name }}{{ $u->status === 'inactive' ? ' (ngừng hoạt động)' : '' }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label for="course_id" class="form-label">Học phần</label>
            <select name="course_id" id="course_id" class="form-select">
              <option value="">Mọi học phần</option>
              @foreach ($courses as $course)
                <option value="{{ $course->id }}" data-university="{{ $course->university_id }}" @selected(request('course_id') == $course->id)>{{ $course->code ? $course->code.' · ' : '' }}{{ $course->name }}{{ $course->status === 'inactive' ? ' (ngừng hoạt động)' : '' }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label for="sort" class="form-label">Sắp xếp theo</label>
            <select name="sort" id="sort" class="form-select">
              <option value="score" @selected(request('sort') !== 'newest')>Độ tin cậy cao nhất</option>
              <option value="newest" @selected(request('sort') === 'newest')>Mới nhất</option>
            </select>
          </div>
        </div>
        <a class="mt-3 align-self-start" href="{{ route('documents.index') }}">Xóa bộ lọc</a>
      </div>
    </div>
  </form>
</div>

@guest
<div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">
  <div><div class="h5 fw-bold mb-1">Tham gia để chia sẻ và mở khóa tài liệu</div>
    <div class="text-body-secondary">Đăng ký tài khoản và nhận ngay +{{ config('points.signup') }} điểm thưởng.</div></div>
  <div class="d-flex gap-2"><a class="btn btn-primary rounded-pill px-4" href="{{ route('register') }}">Đăng ký</a>
    <a class="btn btn-outline-primary rounded-pill px-4" href="{{ route('login') }}">Đăng nhập</a></div>
</div></div>
@endguest

<h2 class="h3 fw-bold mb-3">Tài liệu tải lên</h2>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5">
  @forelse ($docs as $d)
    <div class="col"><x-doc-card :d="$d" /></div>
  @empty
    <p class="w-100 text-body-secondary">Không tìm thấy tài liệu phù hợp.</p>
  @endforelse
</div>
<div class="mt-4">{{ $docs->links() }}</div>

<h2 class="h3 fw-bold mt-5 mb-3">{{ auth()->check() ? 'Gợi ý cho bạn' : 'Tài liệu nổi bật' }}</h2>
<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($recommended as $d)
    <div class="col"><x-doc-card :d="$d" /></div>
  @empty
    <p class="w-100 text-body-secondary">Chưa có tài liệu nào.</p>
  @endforelse
</div>
@endsection

@push('scripts')
<script>
const universityFilter = document.getElementById('university_id');
const courseFilter = document.getElementById('course_id');
function updateCourseOptions() {
  for (const option of courseFilter.querySelectorAll('[data-university]')) {
    const excluded = universityFilter.value !== '' && option.dataset.university !== universityFilter.value;
    if (excluded && option.selected) courseFilter.value = '';
    option.hidden = excluded;
    option.disabled = excluded;
  }
}
universityFilter.addEventListener('change', updateCourseOptions);
updateCourseOptions();
</script>
@endpush
