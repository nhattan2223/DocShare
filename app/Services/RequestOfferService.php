<?php

namespace App\Services;

use App\Exceptions\RequestException;
use App\Models\{DocumentRequest, RequestOffer, User};
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Cache, DB, Log};
use Illuminate\Support\Str;

class RequestOfferService
{
    public function __construct(
        private FileInspector $inspector,
        private StorageService $storage,
        private CreditService $credit,
        private NotificationService $notify,
    ) {}

    /** Gửi file đáp ứng yêu cầu vào bucket private. */
    public function submit(User $user, int $requestId, UploadedFile $file, ?string $note): RequestOffer
    {
        if ($user->role !== 'user') throw new RequestException('Chỉ người dùng mới gửi được file.');
        $info = $this->inspector->inspect($file);                    // 20 MB, định dạng thật, hash (ném DocumentException)

        try {
            return Cache::lock("offer-hash:{$requestId}:{$info['hash']}", 60)->block(10,
                fn () => $this->submitLocked($user, $requestId, $file, $note, $info));
        } catch (LockTimeoutException) {
            throw new RequestException('Hệ thống đang bận, vui lòng thử lại sau ít giây.');
        }
    }

    private function submitLocked(User $user, int $requestId, UploadedFile $file, ?string $note, array $info): RequestOffer
    {
        $this->check($user, $requestId, $info['hash'], false);       // kiểm tra nhanh trước khi upload

        $path = "offers/{$requestId}/" . Str::uuid() . '.' . $info['ext'];
        try {
            $this->storage->put(config('supabase.bucket_private'), $path, $file->getRealPath(), $info['mime']);
        } catch (\Throwable $e) {
            Log::error('Offer upload failed', ['err' => $e->getMessage()]);
            throw new RequestException('Không thể lưu file, vui lòng thử lại.');
        }

        try {
            [$offer, $req] = DB::transaction(function () use ($user, $requestId, $file, $note, $info, $path) {
                $req = $this->check($user, $requestId, $info['hash'], true);   // kiểm tra lại dưới khóa dòng yêu cầu
                $offer = RequestOffer::create([
                    'request_id' => $requestId, 'user_id' => $user->id, 'file_path' => $path,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'extension' => $info['ext'], 'mime_type' => $info['mime'], 'file_size' => $info['size'],
                    'file_hash' => $info['hash'], 'note' => $note, 'status' => 'pending',
                ]);
                return [$offer, $req];
            });
        } catch (\Throwable $e) {
            try { $this->storage->delete(config('supabase.bucket_private'), $path); } catch (\Throwable) {}   // dọn file mồ côi
            throw $e;
        }

        $this->notify->send($req->user_id, 'request_offer_received', 'Có file gửi cho yêu cầu của bạn',
            "Yêu cầu \"{$req->title}\" vừa nhận được một file.", ['url' => "/requests/{$req->id}"]);
        return $offer;
    }

    private function check(User $user, int $requestId, string $hash, bool $lock): DocumentRequest
    {
        $q = DocumentRequest::whereKey($requestId);
        if ($lock) $q->lockForUpdate();                              // hai lần gửi song song xếp hàng, không vượt giới hạn
        $req = $q->firstOrFail();

        if (!$req->isOpenNow()) throw new RequestException('Yêu cầu đã đóng hoặc hết hạn.');
        if ($req->user_id === $user->id) throw new RequestException('Bạn không thể gửi file cho yêu cầu của mình.');

        $count = RequestOffer::where('request_id', $requestId)->where('user_id', $user->id)->count();   // T1: đếm mọi trạng thái
        if ($count >= config('docshare.max_offers_per_request'))
            throw new RequestException('Bạn đã gửi tối đa ' . config('docshare.max_offers_per_request') . ' file cho yêu cầu này.');

        $previousStatus = RequestOffer::where('request_id', $requestId)->where('file_hash', $hash)->latest('id')->value('status');
        if ($previousStatus === 'rejected')
            throw new RequestException('File này đã bị từ chối trong yêu cầu này. Vui lòng chọn file khác.');
        if ($previousStatus !== null)
            throw new RequestException('File này đã được gửi cho yêu cầu này.');
        return $req;
    }

    /** Chấp nhận: người gửi nhận điểm thưởng do hệ thống cấp, người đăng không mất điểm. Yêu cầu vẫn mở, không giới hạn số file. */
    public function accept(User $owner, int $offerId): void
    {
        $info = DB::transaction(function () use ($owner, $offerId) {
            $offer = RequestOffer::findOrFail($offerId);
            $req = DocumentRequest::whereKey($offer->request_id)->lockForUpdate()->firstOrFail();   // khóa yêu cầu trước, offer sau
            $offer = RequestOffer::whereKey($offerId)->lockForUpdate()->firstOrFail();

            if ($req->user_id !== $owner->id) throw new RequestException('Bạn không có quyền xử lý file này.');
            if (!$req->isOpenNow()) throw new RequestException('Yêu cầu đã đóng hoặc hết hạn.');
            if ($offer->status !== 'pending') throw new RequestException('File này đã được xử lý.');

            $offer->update(['status' => 'accepted', 'decided_at' => now()]);
            DB::table('request_offer_previews')->where('offer_id', $offerId)->delete();
            $this->credit->apply($offer->user_id, $req->reward_points, 'request_reward', "request_offer:{$offer->id}",
                'request_offer', $offer->id, "File được chấp nhận: {$req->title}");     // mỗi file được thưởng đúng một lần
            return [$offer->user_id, $req->title, $req->reward_points, $req->id];
        });

        [$sender, $title, $pts, $rid] = $info;
        $this->notify->send($sender, 'offer_accepted', 'File của bạn được chấp nhận',        // gộp với thông báo nhận điểm (S5)
            "File gửi cho yêu cầu \"{$title}\" được chấp nhận, bạn nhận +{$pts} điểm.", ['url' => "/requests/{$rid}"]);
    }

    /** T3: chủ yêu cầu bấm từ chối thì người gửi nhận thông báo; lý do tùy chọn */
    public function reject(User $owner, int $offerId, ?string $reason): void
    {
        $info = DB::transaction(function () use ($owner, $offerId, $reason) {
            $offer = RequestOffer::findOrFail($offerId);
            $req = DocumentRequest::whereKey($offer->request_id)->lockForUpdate()->firstOrFail();
            $offer = RequestOffer::whereKey($offerId)->lockForUpdate()->firstOrFail();

            if ($req->user_id !== $owner->id) throw new RequestException('Bạn không có quyền xử lý file này.');
            if ($offer->status !== 'pending') throw new RequestException('File này đã được xử lý.');

            $offer->update(['status' => 'rejected', 'reject_reason' => $reason, 'decided_at' => now()]);
            DB::table('request_offer_previews')->where('offer_id', $offerId)->delete();
            return [$offer->user_id, $req->title, $req->id];
        });

        [$sender, $title, $rid] = $info;
        $this->notify->send($sender, 'offer_rejected', 'File của bạn bị từ chối',
            "File gửi cho yêu cầu \"{$title}\" bị từ chối" . ($reason ? ": {$reason}" : '.'), ['url' => "/requests/{$rid}"]);
    }

    /** Người gửi tự xóa offer: xóa hẳn bản ghi và file, chỉ khi còn pending */
    public function deleteOwn(User $user, int $offerId): void
    {
        $path = '';
        DB::transaction(function () use ($user, $offerId, &$path) {
            $offer = RequestOffer::whereKey($offerId)->lockForUpdate()->firstOrFail();   // cùng khóa với accept
            if ($offer->user_id !== $user->id) throw new RequestException('Bạn không có quyền xóa file này.');
            if ($offer->status !== 'pending') throw new RequestException('Chỉ xóa được file đang chờ xử lý.');
            $path = $offer->file_path;
            $offer->delete();
        });
        try { $this->storage->delete(config('supabase.bucket_private'), $path); }
        catch (\Throwable $e) { Log::warning('Orphan offer file', ['path' => $path, 'err' => $e->getMessage()]); }
    }

    /** Chỉ cấp link tải bản gốc cho chủ yêu cầu sau khi chấp nhận. */
    public function downloadUrl(User $user, RequestOffer $offer): string
    {
        $offer->loadMissing('request');
        abort_unless($user->id === $offer->request->user_id && $offer->status === 'accepted', 404);
        if (!$offer->hasFile()) throw new RequestException('File đã được xóa.');
        return $this->storage->signedUrl(config('supabase.bucket_private'), $offer->file_path, 60, $offer->original_name);
    }
}
