@extends('layouts.app')
@section('title', 'Tổng quan quản trị')
@section('content')
<h1 class="h3 mb-3">Tổng quan</h1>
<div class="row g-3">
  @foreach ([['Trường đại học',$universities,'admin.universities.index'],['Môn học chung',$subjects,'admin.subjects.index'],['Học phần',$courses,'admin.courses.index']] as [$label,$n,$route])
    <div class="col-6 col-lg-3"><a href="{{ route($route) }}" class="card text-decoration-none h-100"><div class="card-body">
      <div class="text-body-secondary">{{ $label }}</div><div class="stat-num">{{ number_format($n) }}</div></div></a></div>
  @endforeach
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-body-secondary">Người dùng</div><div class="stat-num">{{ number_format($users) }}</div></div></div></div>
</div>
@endsection
