<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('request_offer_previews', function (Blueprint $table) {
            $table->foreignId('offer_id')->primary()->constrained('request_offers')->cascadeOnDelete();
            $table->string('status', 12);
            $table->longText('images')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_offer_previews');
    }
};
