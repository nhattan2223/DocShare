<?php

namespace Tests\Feature;

use App\Models\{DocumentRequest, User};
use App\Services\StorageService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RejectedOfferResubmissionTest extends TestCase
{
    public function test_rejected_content_is_blocked_within_its_request_even_after_file_cleanup(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null]);
        (require database_path('migrations/2026_01_01_000001_create_docshare_tables.php'))->up();
        (require database_path('migrations/2026_12_13_000001_create_request_offer_previews.php'))->up();
        $storage = $this->mock(StorageService::class);
        $storage->shouldReceive('put')->times(3);
        $storage->shouldReceive('delete')->once();
        $owner = $this->user('owner');
        $sender = $this->user('sender');
        $other = $this->user('other');
        $request = DocumentRequest::create(['user_id' => $owner->id, 'title' => 'A', 'reward_points' => 2,
            'expires_at' => now()->addDay(), 'status' => 'open']);
        $url = route('offers.store', $request);
        $content = "%PDF-1.4\nSample";
        $upload = fn ($name, $bytes) => ['file' => UploadedFile::fake()->createWithContent($name, $bytes)];
        $this->actingAs($sender)->post($url, $upload('original.pdf', $content))->assertSessionHasNoErrors();
        $offer = $request->offers()->sole();
        $this->actingAs($owner)->post(route('offers.reject', $offer))->assertSessionHasNoErrors();
        $this->actingAs($sender)->post($url, $upload('renamed.pdf', $content))->assertSessionHasErrors();

        $offer->update(['decided_at' => now()->subDays(config('docshare.rejected_file_days') + 1)]);
        $this->artisan('offers:purge-rejected-files')->assertSuccessful();
        $this->assertSame('', $offer->fresh()->file_path);
        $this->actingAs($other)->post($url, $upload('copy.pdf', $content))->assertSessionHasErrors();
        $this->assertSame(1, $request->offers()->count());

        $this->post($url, $upload('original.pdf', $content.' changed'))->assertSessionHasNoErrors();
        $anotherRequest = $request->replicate();
        $anotherRequest->save();
        $this->post(route('offers.store', $anotherRequest), $upload('original.pdf', $content))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('request_offers', 3);
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => "$name@example.test", 'email_verified_at' => now(),
            'role' => 'user', 'status' => 'active']);
    }
}
