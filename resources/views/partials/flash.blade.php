@if (session('status'))<div data-page-message>{{ session('status') }}</div>@endif
@if ($errors->any())
  <div data-page-message><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<dialog id="message-dialog" class="rounded-4 border shadow p-4" aria-labelledby="message-title" aria-describedby="message-body">
  <h2 id="message-title" class="h5"></h2>
  <div id="message-body" class="mb-4"></div>
  <form method="dialog" class="d-flex justify-content-end gap-2">
    <button value="cancel" class="btn btn-outline-secondary">Hủy</button>
    <button value="ok" class="btn btn-primary">Xác nhận</button>
  </form>
</dialog>
<script src="{{ asset('js/message-dialog.js') }}"></script>
