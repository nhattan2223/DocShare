@extends('layouts.app')
@section('title', 'Thư viện tài liệu')
@section('content')
<h1 class="h3 mb-3">Thư viện tài liệu</h1>
<form method="GET" class="card mb-4"><div class="card-body">
  <div class="d-flex gap-2 mb-3 flex-wrap">
    @foreach (['all'=>'Tất cả','title'=>'Tài liệu','course'=>'Học phần'] as $v => $l)
      <input type="radio" class="btn-check" name="scope" id="s-{{ $v }}" value="{{ $v }}" @checked($scope===$v)>
      <label class="btn btn-outline-primary rounded-pill btn-sm" for="s-{{ $v }}">{{ $l }}</label>
    @endforeach
  </div>
  <div class="row g-2">
    <div class="col-lg-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Từ khóa" maxlength="100"></div>
    <div class="col-lg-3"><select name="university_id" id="university_id" class="form-select"><option value="">Mọi trường</option>
      @foreach ($universities as $u)<option value="{{ $u->id }}" @selected(request('university_id')==$u->id)>{{ $u->short_name ?? $u->name }}{{ $u->status==='inactive' ? ' (ngừng hoạt động)' : '' }}</option>@endforeach</select></div>
    <div class="col-lg-3"><select name="course_id" id="course_id" class="form-select"><option value="">Mọi học phần</option></select></div>
    <div class="col-lg-2"><select name="subject_id" class="form-select"><option value="">Mọi môn chung</option>
      @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected(request('subject_id')==$s->id)>{{ $s->name }}</option>@endforeach</select></div>
  </div>
  <div class="d-flex gap-2 mt-3 align-items-center flex-wrap">
    <select name="sort" class="form-select w-auto"><option value="score" @selected(request('sort')!=='newest')>Uy tín cao nhất</option><option value="newest" @selected(request('sort')==='newest')>Mới nhất</option></select>
    <button class="btn btn-primary rounded-pill px-4">Tìm</button>
    <a class="btn btn-link" href="{{ route('documents.index') }}">Xóa bộ lọc</a>
  </div>
</div></form>

<div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
  @forelse ($docs as $d)<div class="col">@include('partials.doc-card')</div>
  @empty<div class="col-12 text-body-secondary">Không tìm thấy tài liệu phù hợp.</div>@endforelse
</div>
<div class="mt-4">{{ $docs->links() }}</div>
@endsection

@push('scripts')
<script>
const uni = document.getElementById('university_id'), course = document.getElementById('course_id');
async function loadCourses(selected){
  course.innerHTML = '<option value="">Mọi học phần</option>';
  if(!uni.value) return;
  const res = await fetch('/ajax/universities/'+uni.value+'/courses/all', {headers:{'Accept':'application/json'}});
  if(!res.ok) return;
  (await res.json()).forEach(c=>{
    const o = document.createElement('option'); o.value = c.id;
    o.textContent = (c.code ? c.code+' · ' : '') + c.name + (c.status === 'inactive' ? ' (ngừng hoạt động)' : '');
    if(String(c.id) === String(selected)) o.selected = true;
    course.appendChild(o);
  });
}
uni.addEventListener('change', () => loadCourses(null));
loadCourses(@json(request('course_id')));
</script>
@endpush
