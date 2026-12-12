@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">{{ $title }}</h1>
  <form method="POST" action="{{ $refreshRoute }}">@csrf<button class="btn btn-outline-primary rounded-pill btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Làm mới</button></form>
</div>
<p class="small text-body-secondary">Số liệu được lưu tạm tối đa 10 phút.</p>

<div class="row g-3 mb-4">
  @foreach ($cards as $c)
    <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
      <div class="text-body-secondary">{{ $c['label'] }}</div><div class="stat-num">{{ $c['value'] }}</div></div></div></div>
  @endforeach
</div>

<div class="row g-3">
  @foreach ($charts as $c)
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
      <h2 class="h6 fw-bold mb-3">{{ $c['title'] }}</h2>
      @if (count($c['values']))
        <div style="position:relative;height:320px"><canvas id="{{ $c['id'] }}"></canvas></div>
      @else
        <div class="text-body-secondary">Chưa có dữ liệu.</div>
      @endif
    </div></div></div>
  @endforeach
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const charts = @json($charts);
const css = getComputedStyle(document.documentElement);
const color = css.getPropertyValue('--bs-primary').trim() || '#0b5fb8';
const txt = getComputedStyle(document.body).color;
Chart.defaults.color = txt;
charts.forEach(c => {
  const el = document.getElementById(c.id);
  if (!el) return;
  new Chart(el, {
    type: c.type === 'line' ? 'line' : 'bar',
    data: { labels: c.labels, datasets: [{ label: c.label, data: c.values, backgroundColor: color + 'cc', borderColor: color, borderWidth: 2, tension: .3, fill: false }] },
    options: {
      indexAxis: c.type === 'barh' ? 'y' : 'x', responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false },
        tooltip: { callbacks: { title: items => c.full[items[0].dataIndex] || items[0].label } } },   // tên đầy đủ khi rê chuột; Chart.js vẽ bằng canvas nên không chèn HTML
      scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });
});
</script>
@endpush
