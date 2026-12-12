<?php

namespace App\Services;

use App\Models\{Document, PendingDocument, User};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Support\Str;

/** Mọi truy vấn gộp ngay trong MySQL, chỉ trả vài chục dòng; cache 10 phút để nhẹ trên RAM 512 MB */
class StatisticsService
{
    private const TTL = 600;

    public function forgetAdmin(): void { Cache::forget('stats:admin'); }
    public function forgetManager(int $uid): void { Cache::forget("stats:uni:{$uid}"); }

    private function chart(string $id, string $title, string $type, string $label, $rows, string $labelKey = 'label', ?string $fullKey = null, string $valueKey = 'total'): array
    {
        return [
            'id' => $id, 'title' => $title, 'type' => $type, 'label' => $label,
            'labels' => collect($rows)->map(fn ($r) => Str::limit((string) $r->{$labelKey}, 40))->all(),
            'full'   => collect($rows)->map(fn ($r) => (string) ($fullKey ? $r->{$fullKey} : $r->{$labelKey}))->all(),
            'values' => collect($rows)->map(fn ($r) => (int) $r->{$valueKey})->all(),
        ];
    }

    public function admin(): array
    {
        return Cache::remember('stats:admin', self::TTL, function () {
            $byUni = DB::table('documents')->join('universities', 'universities.id', '=', 'documents.university_id')
                ->where('documents.status', 'approved')
                ->groupBy('universities.id', 'universities.name', 'universities.short_name')
                ->selectRaw('COALESCE(universities.short_name, universities.name) AS label, universities.name AS full, COUNT(*) AS total')
                ->orderByDesc('total')->limit(10)->get();

            $bySubject = DB::table('documents')->join('courses', 'courses.id', '=', 'documents.course_id')
                ->join('subjects', 'subjects.id', '=', 'courses.subject_id')->where('documents.status', 'approved')
                ->groupBy('subjects.id', 'subjects.name')
                ->selectRaw('subjects.name AS label, COUNT(*) AS total')->orderByDesc('total')->limit(10)->get();

            // Người dùng mới theo tuần ISO (thứ Hai là đầu tuần), 12 tuần gần nhất; tuần không có ai thì điền 0
            $start = now()->startOfWeek(Carbon::MONDAY)->subWeeks(11)->startOfDay();
            $weekly = DB::table('users')->where('role', 'user')->where('created_at', '>=', $start)
                ->groupBy('wk')
                ->selectRaw('DATE_SUB(DATE(created_at), INTERVAL WEEKDAY(created_at) DAY) AS wk, COUNT(*) AS total')
                ->pluck('total', 'wk');
            $weeks = collect(range(0, 11))->map(function ($i) use ($start, $weekly) {
                $d = $start->copy()->addWeeks($i);
                return (object) ['label' => $d->format('d/m'), 'total' => (int) ($weekly[$d->toDateString()] ?? 0)];
            });

            $top = Document::approved()->where('unlock_count', '>', 0)
                ->orderByDesc('unlock_count')->orderByDesc('id')->limit(10)->get(['title', 'unlock_count']);

            return [
                'cards' => [['label' => 'Tổng điểm lưu thông', 'value' => number_format((int) User::sum('balance'))]],   // Q4: SUM(users.balance)
                'charts' => [
                    $this->chart('c1', 'Số tài liệu theo trường (top 10)', 'barh', 'Tài liệu', $byUni, 'label', 'full'),
                    $this->chart('c2', 'Số tài liệu theo môn học chung (top 10)', 'bar', 'Tài liệu', $bySubject),
                    $this->chart('c3', 'Người dùng mới theo tuần (12 tuần gần nhất)', 'line', 'Người dùng mới', $weeks),
                    $this->chart('c4', 'Tài liệu được mở khóa nhiều nhất (top 10)', 'barh', 'Lượt mở khóa', $top, 'title', null, 'unlock_count'),
                ],
            ];
        });
    }

    /** U4: chỉ số liệu của TRƯỜNG mình. V2: lượt tải = unlock_count. */
    public function manager(int $uid): array
    {
        $data = Cache::remember("stats:uni:{$uid}", self::TTL, function () use ($uid) {
            $docs = fn () => DB::table('documents')->where('documents.university_id', $uid)->where('documents.status', 'approved');

            $top = Document::approved()->where('university_id', $uid)->where('unlock_count', '>', 0)
                ->orderByDesc('unlock_count')->orderByDesc('id')->limit(10)->get(['title', 'unlock_count']);

            $byCourse = $docs()->join('courses', 'courses.id', '=', 'documents.course_id')
                ->groupBy('courses.id', 'courses.name')
                ->selectRaw('courses.name AS label, COUNT(*) AS total')->orderByDesc('total')->limit(10)->get();

            $bySubject = $docs()->join('courses', 'courses.id', '=', 'documents.course_id')
                ->join('subjects', 'subjects.id', '=', 'courses.subject_id')
                ->groupBy('subjects.id', 'subjects.name')
                ->selectRaw('subjects.name AS label, COUNT(*) AS total')->orderByDesc('total')->limit(10)->get();

            $unlockByCourse = $docs()->join('courses', 'courses.id', '=', 'documents.course_id')
                ->groupBy('courses.id', 'courses.name')->havingRaw('SUM(documents.unlock_count) > 0')
                ->selectRaw('courses.name AS label, SUM(documents.unlock_count) AS total')->orderByDesc('total')->limit(10)->get();

            return [
                'cards' => [
                    ['label' => 'Tài liệu đang hiển thị', 'value' => number_format((int) $docs()->count())],
                    ['label' => 'Tổng lượt mở khóa', 'value' => number_format((int) $docs()->sum('documents.unlock_count'))],
                ],
                'charts' => [
                    $this->chart('c1', 'Tài liệu được mở khóa nhiều nhất của trường (top 10)', 'barh', 'Lượt mở khóa', $top, 'title', null, 'unlock_count'),
                    $this->chart('c2', 'Số tài liệu theo học phần (top 10)', 'barh', 'Tài liệu', $byCourse),
                    $this->chart('c3', 'Số tài liệu theo môn học chung', 'bar', 'Tài liệu', $bySubject),
                    $this->chart('c4', 'Học phần có nhiều lượt mở khóa nhất (top 10)', 'barh', 'Lượt mở khóa', $unlockByCourse),
                ],
            ];
        });

        // Số tài liệu chờ duyệt không cache để luôn đúng
        $data['cards'][] = ['label' => 'Đang chờ duyệt', 'value' => number_format(PendingDocument::where('university_id', $uid)->count())];
        return $data;
    }
}
