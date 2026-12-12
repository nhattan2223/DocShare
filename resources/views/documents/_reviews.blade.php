<div id="reviews" class="mt-5">
  <h2 class="h4 fw-bold mb-3">Đánh giá và nhận xét</h2>

  @if ($doc->status === 'approved' && $unlocked && auth()->user()?->role === 'user')
    <div class="card mb-4"><div class="card-body p-4">
      <form method="POST" action="{{ route('documents.rating.store', $doc) }}">@csrf
        <label class="form-label fw-semibold">{{ $myRating ? 'Đánh giá của bạn (bạn có thể sửa)' : 'Tài liệu này có hữu ích không?' }}</label>
        <textarea name="review_text" rows="3" maxlength="500" class="form-control mb-3" placeholder="Nhận xét (không bắt buộc, tối đa 500 ký tự)">{{ old('review_text', $myRating?->review_text) }}</textarea>
        <div class="d-flex flex-wrap gap-2">
          <button name="is_helpful" value="1" class="btn {{ $myRating?->is_helpful === true ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill px-4"><i class="bi bi-hand-thumbs-up me-1"></i>Hữu ích</button>
          <button name="is_helpful" value="0" class="btn {{ $myRating?->is_helpful === false ? 'btn-danger' : 'btn-outline-danger' }} rounded-pill px-4"><i class="bi bi-hand-thumbs-down me-1"></i>Không hữu ích</button>
        </div>
      </form>
      @if ($myRating)
        <form method="POST" action="{{ route('documents.rating.destroy', $doc) }}" class="mt-3" onsubmit="return confirm('Xóa đánh giá của bạn?')">@csrf @method('DELETE')
          <button class="btn btn-link text-danger p-0">Xóa đánh giá của tôi</button></form>
      @endif
    </div></div>
  @elseif (!$isAuthor && $doc->status === 'approved')
    <p class="text-body-secondary">Chỉ người đã mở khóa tài liệu mới được đánh giá.</p>
  @endif

  @forelse ($reviews as $rv)
    <div class="card mb-2"><div class="card-body py-3">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><strong>{{ $rv->user->name }}</strong>
          <span class="badge {{ $rv->is_helpful ? 'text-bg-success' : 'text-bg-danger' }} ms-2">{{ $rv->is_helpful ? 'Hữu ích' : 'Không hữu ích' }}</span></div>
        <span class="small text-body-secondary">{{ $rv->updated_at->format('d/m/Y H:i') }}</span>
      </div>
      <div class="mt-2" style="white-space:pre-line">{{ $rv->review_text }}</div>
    </div></div>
  @empty
    <p class="text-body-secondary">Chưa có nhận xét nào.</p>
  @endforelse
  <div class="mt-3">{{ $reviews->links() }}</div>
</div>
