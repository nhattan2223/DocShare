<div class="modal fade" id="offerPreview" tabindex="-1" aria-labelledby="offerPreviewTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 id="offerPreviewTitle" class="modal-title h5 text-break"></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body" aria-live="polite"></div>
    </div>
  </div>
</div>
@push('scripts')
<script>
(() => {
  const modal = document.getElementById('offerPreview');
  const body = modal.querySelector('.modal-body');
  let active, timer;

  modal.addEventListener('hide.bs.modal', () => {
    active?.abort();
    clearTimeout(timer);
    body.replaceChildren();
  });
  modal.addEventListener('show.bs.modal', async event => {
    const { preview, filename } = event.relatedTarget.dataset;
    modal.querySelector('h2').textContent = filename;
    body.textContent = 'Đang chuẩn bị bản xem trước…';
    active = new AbortController();
    const { signal } = active;
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content };

    function showError(error) {
      if (signal.aborted) return;
      body.textContent = error.message === '404' ? 'Bản xem trước không còn khả dụng.'
        : 'Không thể mở bản xem trước. Hãy đóng và mở lại để thử lại.';
    }
    async function load() {
      try {
        const response = await fetch(preview, { headers, signal, cache: 'no-store' });
        if (!response.ok) throw new Error(String(response.status));
        const result = await response.json();
        if (signal.aborted) return;
        if (result.status === 'pending') {
          timer = setTimeout(load, 4000);
          return;
        }
        if (result.status !== 'ready') throw new Error('failed');
        body.replaceChildren(...result.images.map((data, index) => {
          const image = new Image();
          image.alt = 'Trang ' + (index + 1);
          image.className = 'd-block img-fluid mx-auto mb-2';
          image.src = 'data:image/webp;base64,' + data;
          return image;
        }));
      } catch (error) { showError(error); }
    }
    try {
      const response = await fetch(preview, { method: 'POST', headers, signal });
      if (!response.ok) throw new Error(String(response.status));
      await load();
    } catch (error) { showError(error); }
  });
})();
</script>
@endpush
