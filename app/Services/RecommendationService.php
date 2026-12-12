<?php

namespace App\Services;

use App\Models\{Document, Unlock, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RecommendationService
{
    private const TOTAL = 10;

    public function forUser(?User $user): Collection
    {
        $ids = ($user && $user->role === 'user')
            ? Cache::remember("recs:{$user->id}", 300, fn () => $this->build($user)->all())   // chỉ cache danh sách id
            : $this->topOverall()->all();

        if (!$ids) return collect();
        $docs = $this->load($ids);
        return collect($ids)->map(fn ($id) => $docs->get($id))->filter()->values();
    }

    /** Gọi khi người dùng vừa mở khóa tài liệu để gợi ý cập nhật ngay */
    public function forget(int $userId): void { Cache::forget("recs:{$userId}"); }

    private function build(User $user): Collection
    {
        // Tối đa 4 môn mở khóa nhiều nhất; đồng hạng thì môn mở khóa gần nhất trước; tài liệu đã gỡ không tính (N3)
        $subjects = Unlock::query()
            ->join('documents', 'documents.id', '=', 'unlocks.document_id')
            ->join('courses', 'courses.id', '=', 'documents.course_id')
            ->where('unlocks.user_id', $user->id)->where('documents.status', 'approved')
            ->groupBy('courses.subject_id')
            ->selectRaw('courses.subject_id, COUNT(*) AS c, MAX(unlocks.created_at) AS last_at')
            ->orderByDesc('c')->orderByDesc('last_at')->limit(4)->get();

        if ($subjects->isEmpty()) return $this->topOverall($user);          // user mới

        $quotas = match ($subjects->count()) { 4 => [5, 2, 2, 1], 3 => [6, 3, 1], 2 => [7, 3], default => [10] };

        $ids = collect();
        foreach ($subjects as $i => $s) {
            $ids = $ids->merge(
                $this->base($user)->whereHas('course', fn ($c) => $c->where('subject_id', $s->subject_id))
                    ->limit($quotas[$i])->pluck('id')
            );
        }
        if ($ids->count() < self::TOTAL) {                                  // môn không đủ: bù từ top toàn hệ thống
            $ids = $ids->merge($this->topOverall($user, $ids->all(), self::TOTAL - $ids->count()));
        }
        return $ids->values();
    }

    /** Tài liệu approved, không phải của mình, chưa mở khóa, điểm uy tín cao nhất */
    private function base(?User $user)
    {
        return Document::approved()
            ->when($user, fn ($q) => $q->where('user_id', '!=', $user->id)
                ->whereNotIn('id', Unlock::where('user_id', $user->id)->select('document_id')))
            ->orderByDesc('quality_score')->orderByDesc('id');
    }

    private function topOverall(?User $user = null, array $exclude = [], int $limit = self::TOTAL): Collection
    {
        return $this->base($user)->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))->limit($limit)->pluck('id');
    }

    private function load(array $ids): Collection
    {
        return Document::approved()->with(['course:id,name', 'university:id,name,short_name', 'firstPreview'])
            ->whereIn('id', $ids)->get()->keyBy('id');
    }
}
