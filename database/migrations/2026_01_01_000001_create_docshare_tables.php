<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ERD v3: 16 bảng + password_reset_tokens + sessions.
 * Xóa migration mặc định 0001_01_01_000000_create_users_table.php của Laravel (bảng users khác cấu trúc).
 * Giữ migration mặc định của cache (cache, cache_locks) và jobs (jobs, job_batches, failed_jobs).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('universities', function (Blueprint $t) {
            $t->id();
            $t->string('name', 191)->unique();
            $t->string('short_name', 30)->nullable()->unique();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->unique();
            $t->timestamps();
        });

        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('university_id')->constrained()->restrictOnDelete();
            $t->foreignId('subject_id')->constrained()->restrictOnDelete();
            $t->string('code', 30)->nullable();
            $t->string('name', 191);
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
            $t->unique(['university_id', 'name']);
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('email', 191)->unique();
            $t->string('password', 255)->nullable();                 // NULL cho tài khoản Google
            $t->string('google_id', 191)->nullable()->unique();
            $t->enum('role', ['admin', 'manager', 'user'])->default('user');
            $t->foreignId('university_id')->nullable()->constrained()->restrictOnDelete();   // chỉ dùng cho Manager
            $t->unsignedInteger('balance')->default(0);
            $t->enum('status', ['active', 'locked'])->default('active');
            $t->timestamp('email_verified_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('university_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('custom_university_name', 191)->nullable();
            $t->string('custom_course_name', 191)->nullable();
            $t->string('title', 255);
            $t->text('description')->nullable();
            $t->enum('status', ['pending', 'approved', 'rejected', 'removed'])->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reject_reason', 500)->nullable();
            $t->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('removed_at')->nullable();
            $t->string('removed_reason', 500)->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('file_path', 500);
            $t->string('original_name', 255);
            $t->enum('extension', ['pdf', 'docx', 'pptx']);
            $t->string('mime_type', 100);
            $t->unsignedInteger('file_size');
            $t->char('file_hash', 64)->index();                      // index thường, chặn trùng làm trong code (E2)
            $t->unsignedSmallInteger('page_count')->nullable();
            $t->enum('preview_status', ['pending', 'ready', 'failed'])->default('pending');
            $t->unsignedInteger('view_count')->default(0);
            $t->unsignedInteger('unlock_count')->default(0);
            $t->unsignedInteger('helpful_count')->default(0);
            $t->unsignedInteger('unhelpful_count')->default(0);
            $t->decimal('quality_score', 5, 2)->default(0);
            $t->timestamps();

            $t->index(['status', 'course_id']);
            $t->index(['status', 'university_id']);
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('unlocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('document_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('points_spent');
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['user_id', 'document_id']);
            $t->index('document_id');
        });

        Schema::create('document_previews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('page_number');
            $t->string('image_path', 500);
            $t->unique(['document_id', 'page_number']);
        });

        Schema::create('document_ratings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->boolean('is_helpful');
            $t->text('review_text')->nullable();
            $t->timestamps();
            $t->unique(['document_id', 'user_id']);
        });

        Schema::create('document_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['document_id', 'user_id']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action', 60);
            $t->string('target_type', 40);
            $t->unsignedBigInteger('target_id')->nullable();
            $t->json('detail')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['target_type', 'target_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 50);
            $t->string('title', 191);
            $t->string('message', 500);
            $t->json('data')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('collections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 150);
            $t->string('description', 500)->nullable();
            $t->enum('visibility', ['private', 'public'])->default('private');
            $t->char('share_token', 32)->unique();
            $t->timestamps();
            $t->index(['user_id', 'visibility']);
        });

        Schema::create('collection_documents', function (Blueprint $t) {
            $t->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->primary(['collection_id', 'document_id']);
        });

        Schema::create('document_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('title', 255);
            $t->text('description')->nullable();
            $t->unsignedTinyInteger('reward_points');
            $t->enum('status', ['open', 'cancelled', 'expired'])->default('open');
            $t->dateTime('expires_at');
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'expires_at']);
            $t->index(['user_id', 'created_at']);
        });

        Schema::create('request_offers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('request_id')->constrained('document_requests')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('file_path', 500);                            // '' = file đã được dọn sau 30 ngày
            $t->string('original_name', 255);
            $t->enum('extension', ['pdf', 'docx', 'pptx']);
            $t->string('mime_type', 100);
            $t->unsignedInteger('file_size');
            $t->char('file_hash', 64);
            $t->string('note', 500)->nullable();
            $t->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $t->string('reject_reason', 500)->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['request_id', 'status']);
            $t->index(['request_id', 'file_hash']);
            $t->index('user_id');
        });

        Schema::create('credit_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->integer('amount');
            $t->unsignedInteger('balance_after');
            $t->enum('type', ['signup_bonus', 'document_approved', 'unlock_spend',
                              'unlock_earn', 'helpful_bonus', 'revoke', 'request_reward']);
            $t->enum('reference_type', ['document', 'unlock', 'request', 'request_offer'])->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();      // không có FK vì trỏ tới nhiều bảng
            $t->string('note', 255)->nullable();
            $t->string('idempotency_key', 120)->unique();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['credit_transactions', 'request_offers', 'document_requests', 'collection_documents', 'collections',
                  'notifications', 'audit_logs', 'document_views', 'document_ratings', 'document_previews', 'unlocks',
                  'documents', 'sessions', 'password_reset_tokens', 'users', 'courses', 'subjects', 'universities'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
