@if (auth()->check() && auth()->user()->role === 'user' && $doc->status === 'approved')
  <hr>
  @if ($myCollections->isEmpty())
    <a href="{{ route('collections.create') }}" class="btn btn-outline-primary rounded-pill w-100"><i class="bi bi-bookmark-plus me-1"></i>Tạo bộ sưu tập để lưu tài liệu</a>
  @else
    <form method="POST" data-tpl="{{ url('/collections/__ID__/documents/'.$doc->id) }}"
          onsubmit="this.action=this.dataset.tpl.replace('__ID__', this.collection_id.value)">@csrf
      <label class="form-label small mb-1">Thêm vào bộ sưu tập</label>
      <div class="input-group">
        <select name="collection_id" class="form-select" required>
          @foreach ($myCollections as $mc)
            <option value="{{ $mc->id }}" @disabled($mc->has_doc)>{{ $mc->name }}{{ $mc->has_doc ? ' (đã có)' : '' }}</option>
          @endforeach
        </select>
        <button class="btn btn-outline-primary"><i class="bi bi-bookmark-plus"></i> Thêm</button>
      </div>
    </form>
  @endif
@endif
