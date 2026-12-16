<?php

namespace Tests\Feature;

use App\Jobs\GenerateOfferPreview;
use App\Models\{DocumentRequest, RequestOffer, User};
use App\Services\{DocumentRequestService, PreviewService, StorageService};
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OfferPreviewTest extends TestCase
{
    private User $owner;
    private User $sender;
    private DocumentRequest $requestDoc;
    private RequestOffer $offer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        (require database_path('migrations/2026_01_01_000001_create_docshare_tables.php'))->up();
        (require database_path('migrations/2026_12_13_000001_create_request_offer_previews.php'))->up();
        Queue::fake();
        $this->owner = $this->user('Owner');
        $this->sender = $this->user('Sender');
        $this->requestDoc = DocumentRequest::create(['user_id' => $this->owner->id, 'title' => 'Test',
            'reward_points' => 2, 'expires_at' => now()->addDay(), 'status' => 'open']);
        $this->offer = $this->requestDoc->offers()->create(['user_id' => $this->sender->id,
            'file_path' => 'offers/source.pdf', 'original_name' => 'source.pdf', 'extension' => 'pdf',
            'mime_type' => 'application/pdf', 'file_size' => 100, 'file_hash' => str_repeat('a', 64)]);
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => "$name@example.test", 'email_verified_at' => now(),
            'role' => 'user', 'status' => 'active']);
    }

    private function prepare(): void
    {
        $this->actingAs($this->owner)->post(route('offers.preview.prepare', $this->offer))->assertNoContent();
    }

    public function test_only_owner_can_preview_and_accept_before_downloading(): void
    {
        $url = route('offers.preview', $this->offer);
        $download = route('offers.download', $this->offer);
        foreach ([$this->sender, $this->user('Other')] as $user) {
            $this->actingAs($user)->post($url)->assertNotFound();
            $this->get($url)->assertNotFound();
            $this->get($download)->assertNotFound();
        }
        $this->prepare();
        $this->prepare();
        Queue::assertPushed(GenerateOfferPreview::class, 1);
        $show = route('requests.show', $this->requestDoc);
        $this->get($show)->assertOk()->assertSee('Xem trước')->assertDontSee($download);
        $this->get($download)->assertNotFound();
        $this->getJson($url)->assertJsonPath('status', 'pending');
        $renderer = $this->mock(PreviewService::class);
        $renderer->shouldReceive('render')->once()->andReturnUsing(
            fn ($path, $extension, $consume) => $consume(1, [__FILE__]));
        (new GenerateOfferPreview($this->offer->id))->handle($renderer);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'ready')
            ->assertJsonPath('images.0', base64_encode(file_get_contents(__FILE__)));
        $this->post(route('offers.accept', $this->offer))->assertRedirect();
        $this->assertDatabaseCount('request_offer_previews', 0);
        $this->get($url)->assertNotFound();
        $this->post(route('requests.cancel', $this->requestDoc))->assertRedirect();
        $this->get($show)->assertOk()->assertSee($download)->assertDontSee('data-bs-target="#offerPreview"', false);
        $this->mock(StorageService::class)->shouldReceive('signedUrl')->once()
            ->with(config('supabase.bucket_private'), 'offers/source.pdf', 60, 'source.pdf')
            ->andReturn('https://example.test/file');
        $this->get($download)->assertRedirect('https://example.test/file');
        $this->actingAs($this->sender)->get($download)->assertNotFound();
    }

    public function test_rejection_during_generation_does_not_recreate_preview(): void
    {
        $this->prepare();
        $renderer = $this->mock(PreviewService::class);
        $renderer->shouldReceive('render')->once()->andReturnUsing(function ($path, $extension, $consume) {
            $this->post(route('offers.reject', $this->offer))->assertRedirect();
            $consume(1, [__FILE__]);
        });
        (new GenerateOfferPreview($this->offer->id))->handle($renderer);
        $this->assertDatabaseCount('request_offer_previews', 0);
        $download = route('offers.download', $this->offer);
        $this->get(route('requests.show', $this->requestDoc))->assertOk()
            ->assertSee('Bị từ chối')->assertDontSee($download);
        $this->get($download)->assertNotFound();
        $this->get(route('offers.preview', $this->offer))->assertNotFound();
        $this->actingAs($this->sender)->get($download)->assertNotFound();
    }

    public function test_expiry_blocks_preview_before_scheduled_cleanup(): void
    {
        $this->prepare();
        $this->requestDoc->update(['expires_at' => now()->subMinute()]);
        $this->get(route('offers.preview', $this->offer))->assertNotFound();
        app(DocumentRequestService::class)->expireDue();
        $this->assertDatabaseCount('request_offer_previews', 0);
    }

    public function test_cancelling_request_removes_previews(): void
    {
        $this->prepare();
        $this->post(route('requests.cancel', $this->requestDoc))->assertRedirect();
        $this->assertDatabaseCount('request_offer_previews', 0);
    }

    public function test_failed_preview_can_be_retried_and_withdrawal_cleans_it_up(): void
    {
        $this->prepare();
        (new GenerateOfferPreview($this->offer->id))->failed(new \RuntimeException('Render failed'));
        $this->getJson(route('offers.preview', $this->offer))->assertJsonPath('status', 'failed');
        $this->prepare();
        Queue::assertPushed(GenerateOfferPreview::class, 2);
        $this->mock(StorageService::class)->shouldReceive('delete')->once();
        $this->actingAs($this->sender)->delete(route('offers.destroy', $this->offer))->assertRedirect();
        $this->assertDatabaseCount('request_offer_previews', 0);
    }
}
