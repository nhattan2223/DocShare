<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateOfferPreview;
use App\Models\{DocumentRequest, RequestOffer};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfferPreviewController extends Controller
{
    public function prepare(Request $request, RequestOffer $offer)
    {
        DB::transaction(function () use ($request, $offer) {
            $parent = DocumentRequest::whereKey($offer->request_id)->lockForUpdate()->firstOrFail();
            $offer = RequestOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            $offer->setRelation('request', $parent);
            abort_unless($parent->user_id === $request->user()->id && $offer->canPreview(), 404);

            $preview = DB::table('request_offer_previews')->where('offer_id', $offer->id);
            if (in_array($preview->value('status'), ['pending', 'ready'], true)) return;

            $preview->updateOrInsert(['offer_id' => $offer->id], ['status' => 'pending']);
            // Hàng đợi database và trạng thái pending cùng được ghi trong giao dịch.
            GenerateOfferPreview::dispatch($offer->id);
        });
        return response()->noContent();
    }

    public function show(Request $request, RequestOffer $offer)
    {
        abort_unless($offer->request->user_id === $request->user()->id && $offer->canPreview(), 404);
        $preview = DB::table('request_offer_previews')->where('offer_id', $offer->id)->first();
        abort_unless($preview, 404);
        return response()->json([
            'status' => $preview->status,
            'images' => $preview->images ? json_decode($preview->images, true, flags: JSON_THROW_ON_ERROR) : [],
        ])->header('Cache-Control', 'private, no-store');
    }
}
