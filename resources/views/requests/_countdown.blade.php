@push('scripts')
<script>
function fmtLeft(ms){
  const s = Math.floor(ms/1000), d = Math.floor(s/86400), h = Math.floor(s%86400/3600), m = Math.floor(s%3600/60), x = s%60;
  return (d ? d + ' ngày ' : '') + String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(x).padStart(2,'0');
}
function tick(){
  document.querySelectorAll('[data-countdown]').forEach(el => {
    const ms = new Date(el.dataset.countdown) - Date.now();
    if (ms <= 0) {
      el.textContent = 'Đã hết hạn'; el.classList.add('text-danger');
      if (el.dataset.reload && !el.dataset.done) { el.dataset.done = 1; setTimeout(() => location.reload(), 1500); }
    } else { el.textContent = 'Còn ' + fmtLeft(ms); }
  });
}
tick(); setInterval(tick, 1000);
</script>
@endpush
