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

  <div class="mb-3"><label class="form-label d-block">Trường và học phần</label>
    @php $mode = old('mode', 'existing'); @endphp
    <div class="btn-group flex-wrap" role="group">
      @foreach (['existing' => 'Chọn từ danh sách', 'new_course' => 'Học phần chưa có', 'new_university' => 'Trường chưa có'] as $v => $l)
        <input type="radio" class="btn-check" name="mode" id="m-{{ $v }}" value="{{ $v }}" @checked($mode === $v)>
        <label class="btn btn-outline-primary" for="m-{{ $v }}">{{ $l }}</label>
      @endforeach
    </div>
    <div id="hint" class="form-text mt-2"></div>
  </div>

  <div class="mb-3" data-g="g-uni"><label class="form-label">Trường</label>
    <select name="university_id" id="university_id" class="form-select">
      <option value="">-- Chọn trường --</option>
      @foreach ($universities as $u)<option value="{{ $u->id }}" @selected(old('university_id')==$u->id)>{{ $u->name }}</option>@endforeach
    </select></div>
  <div class="mb-3" data-g="g-course"><label class="form-label">Học phần</label>
    <select name="course_id" id="course_id" class="form-select"><option value="">-- Chọn học phần --</option></select></div>
  <div class="mb-3" data-g="g-uname"><label class="form-label">Tên trường</label>
    <input name="custom_university_name" value="{{ old('custom_university_name') }}" maxlength="191" class="form-control"></div>
  <div class="mb-3" data-g="g-cname"><label class="form-label">Tên học phần</label>
    <input name="custom_course_name" value="{{ old('custom_course_name') }}" maxlength="191" class="form-control"></div>

  <div class="mb-3"><label class="form-label">File (PDF, DOCX, PPTX, tối đa 20 MB)</label>
    <input type="file" name="file" accept=".pdf,.docx,.pptx" class="form-control" required></div>
  <p class="text-body-secondary small">Mỗi ngày bạn đăng tối đa {{ config('docshare.daily_upload_limit') }} tài liệu.</p>
  <button class="btn btn-primary rounded-pill px-4">Đăng tài liệu</button>
</form></div></div>
@endsection

@push('scripts')
<script>
const modes = {existing:['g-uni','g-course'], new_course:['g-uni','g-cname'], new_university:['g-uname','g-cname']};
const hints = {existing:'Tài liệu được duyệt ngay và bạn nhận +2 điểm.',
  new_course:'Tài liệu chờ Manager của trường hoặc Admin duyệt và bị ẩn cho tới khi được duyệt.',
  new_university:'Tài liệu chờ Admin duyệt và bị ẩn cho tới khi được duyệt.'};
function setMode(m){
  document.querySelectorAll('[data-g]').forEach(g=>{
    const on = modes[m].includes(g.dataset.g);
    g.classList.toggle('d-none', !on);
    g.querySelectorAll('input,select').forEach(i=>i.disabled = !on);
  });
  document.getElementById('hint').textContent = hints[m];
}
const uni = document.getElementById('university_id'), course = document.getElementById('course_id');
async function loadCourses(selected){
  course.innerHTML = '<option value="">-- Chọn học phần --</option>';
  if(!uni.value) return;
  const res = await fetch('/ajax/universities/'+uni.value+'/courses', {headers:{'Accept':'application/json'}});
  if(!res.ok) return;
  (await res.json()).forEach(c=>{
    const o = document.createElement('option'); o.value = c.id;
    o.textContent = c.code ? c.code+' · '+c.name : c.name;
    if(String(c.id) === String(selected)) o.selected = true;
    course.appendChild(o);
  });
}
document.querySelectorAll('input[name=mode]').forEach(r=>r.addEventListener('change',()=>setMode(r.value)));
uni.addEventListener('change',()=>loadCourses(null));
setMode(document.querySelector('input[name=mode]:checked').value);
loadCourses(@json(old('course_id')));
</script>
@endpush
