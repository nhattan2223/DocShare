-- DocShare | MySQL Workbench
-- Chay toan bo script mot lan tren schema moi hoac rong.
CREATE DATABASE IF NOT EXISTS `docshare` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `docshare`;

create table `migrations` (
    `id` int unsigned not null auto_increment primary key,
    `migration` varchar(255) not null,
    `batch` int not null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';

-- 0001_01_01_000001_create_cache_table
create table `cache` (
    `key` varchar(255) not null,
    `value` mediumtext not null,
    `expiration` int not null,
    primary key (`key`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `cache` add index `cache_expiration_index`(`expiration`);
create table `cache_locks` (
    `key` varchar(255) not null,
    `owner` varchar(255) not null,
    `expiration` int not null,
    primary key (`key`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `cache_locks` add index `cache_locks_expiration_index`(`expiration`);

-- 0001_01_01_000002_create_jobs_table
create table `jobs` (
    `id` bigint unsigned not null auto_increment primary key,
    `queue` varchar(255) not null,
    `payload` longtext not null,
    `attempts` tinyint unsigned not null,
    `reserved_at` int unsigned null,
    `available_at` int unsigned not null,
    `created_at` int unsigned not null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `jobs` add index `jobs_queue_index`(`queue`);
create table `job_batches` (
    `id` varchar(255) not null,
    `name` varchar(255) not null,
    `total_jobs` int not null,
    `pending_jobs` int not null,
    `failed_jobs` int not null,
    `failed_job_ids` longtext not null,
    `options` mediumtext null,
    `cancelled_at` int null,
    `created_at` int not null,
    `finished_at` int null,
    primary key (`id`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `failed_jobs` (
    `id` bigint unsigned not null auto_increment primary key,
    `uuid` varchar(255) not null,
    `connection` text not null,
    `queue` text not null,
    `payload` longtext not null,
    `exception` longtext not null,
    `failed_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `failed_jobs` add unique `failed_jobs_uuid_unique`(`uuid`);

-- 2026_01_01_000001_create_docshare_tables
create table `universities` (
    `id` bigint unsigned not null auto_increment primary key,
    `name` varchar(191) not null,
    `short_name` varchar(30) null,
    `status` enum('active', 'inactive') not null default 'active',
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `universities` add unique `universities_name_unique`(`name`);
alter table `universities` add unique `universities_short_name_unique`(`short_name`);
create table `subjects` (
    `id` bigint unsigned not null auto_increment primary key,
    `name` varchar(150) not null,
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `subjects` add unique `subjects_name_unique`(`name`);
create table `courses` (
    `id` bigint unsigned not null auto_increment primary key,
    `university_id` bigint unsigned not null,
    `subject_id` bigint unsigned not null,
    `code` varchar(30) null,
    `name` varchar(191) not null,
    `status` enum('active', 'inactive') not null default 'active',
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `courses` add constraint `courses_university_id_foreign` foreign key (`university_id`) references `universities` (`id`) on delete restrict;
alter table `courses` add constraint `courses_subject_id_foreign` foreign key (`subject_id`) references `subjects` (`id`) on delete restrict;
alter table `courses` add unique `courses_university_id_name_unique`(`university_id`, `name`);
create table `users` (
    `id` bigint unsigned not null auto_increment primary key,
    `name` varchar(100) not null,
    `email` varchar(191) not null,
    `password` varchar(255) null,
    `google_id` varchar(191) null,
    `role` enum('admin', 'manager', 'user') not null default 'user',
    `university_id` bigint unsigned null,
    `balance` int unsigned not null default '0',
    `status` enum('active', 'locked') not null default 'active',
    `email_verified_at` timestamp null,
    `remember_token` varchar(100) null,
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `users` add constraint `users_university_id_foreign` foreign key (`university_id`) references `universities` (`id`) on delete restrict;
alter table `users` add unique `users_email_unique`(`email`);
alter table `users` add unique `users_google_id_unique`(`google_id`);
create table `password_reset_tokens` (
    `email` varchar(255) not null,
    `token` varchar(255) not null,
    `created_at` timestamp null,
    primary key (`email`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `sessions` (
    `id` varchar(255) not null,
    `user_id` bigint unsigned null,
    `ip_address` varchar(45) null,
    `user_agent` text null,
    `payload` longtext not null,
    `last_activity` int not null,
    primary key (`id`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sessions` add index `sessions_user_id_index`(`user_id`);
alter table `sessions` add index `sessions_last_activity_index`(`last_activity`);
create table `documents` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `university_id` bigint unsigned null,
    `course_id` bigint unsigned null,
    `custom_university_name` varchar(191) null,
    `custom_course_name` varchar(191) null,
    `title` varchar(255) not null,
    `description` text null,
    `status` enum('pending', 'approved', 'rejected', 'removed') not null default 'pending',
    `reviewed_by` bigint unsigned null,
    `reviewed_at` timestamp null,
    `reject_reason` varchar(500) null,
    `removed_by` bigint unsigned null,
    `removed_at` timestamp null,
    `removed_reason` varchar(500) null,
    `approved_at` timestamp null,
    `file_path` varchar(500) not null,
    `original_name` varchar(255) not null,
    `extension` enum('pdf', 'docx', 'pptx') not null,
    `mime_type` varchar(100) not null,
    `file_size` int unsigned not null,
    `file_hash` char(64) not null,
    `page_count` smallint unsigned null,
    `preview_status` enum('pending', 'ready', 'failed') not null default 'pending',
    `view_count` int unsigned not null default '0',
    `unlock_count` int unsigned not null default '0',
    `helpful_count` int unsigned not null default '0',
    `unhelpful_count` int unsigned not null default '0',
    `quality_score` decimal(5, 2) not null default '0',
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `documents` add constraint `documents_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete restrict;
alter table `documents` add constraint `documents_university_id_foreign` foreign key (`university_id`) references `universities` (`id`) on delete restrict;
alter table `documents` add constraint `documents_course_id_foreign` foreign key (`course_id`) references `courses` (`id`) on delete restrict;
alter table `documents` add constraint `documents_reviewed_by_foreign` foreign key (`reviewed_by`) references `users` (`id`) on delete set null;
alter table `documents` add constraint `documents_removed_by_foreign` foreign key (`removed_by`) references `users` (`id`) on delete set null;
alter table `documents` add index `documents_status_course_id_index`(`status`, `course_id`);
alter table `documents` add index `documents_status_university_id_index`(`status`, `university_id`);
alter table `documents` add index `documents_user_id_created_at_index`(`user_id`, `created_at`);
alter table `documents` add index `documents_file_hash_index`(`file_hash`);
create table `unlocks` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `document_id` bigint unsigned not null,
    `points_spent` smallint unsigned not null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `unlocks` add constraint `unlocks_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete restrict;
alter table `unlocks` add constraint `unlocks_document_id_foreign` foreign key (`document_id`) references `documents` (`id`) on delete restrict;
alter table `unlocks` add unique `unlocks_user_id_document_id_unique`(`user_id`, `document_id`);
alter table `unlocks` add index `unlocks_document_id_index`(`document_id`);
create table `document_previews` (
    `id` bigint unsigned not null auto_increment primary key,
    `document_id` bigint unsigned not null,
    `page_number` tinyint unsigned not null,
    `image_path` varchar(500) not null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `document_previews` add constraint `document_previews_document_id_foreign` foreign key (`document_id`) references `documents` (`id`) on delete cascade;
alter table `document_previews` add unique `document_previews_document_id_page_number_unique`(`document_id`, `page_number`);
create table `document_ratings` (
    `id` bigint unsigned not null auto_increment primary key,
    `document_id` bigint unsigned not null,
    `user_id` bigint unsigned not null,
    `is_helpful` tinyint(1) not null,
    `review_text` text null,
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `document_ratings` add constraint `document_ratings_document_id_foreign` foreign key (`document_id`) references `documents` (`id`) on delete cascade;
alter table `document_ratings` add constraint `document_ratings_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `document_ratings` add unique `document_ratings_document_id_user_id_unique`(`document_id`, `user_id`);
create table `document_views` (
    `id` bigint unsigned not null auto_increment primary key,
    `document_id` bigint unsigned not null,
    `user_id` bigint unsigned not null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `document_views` add constraint `document_views_document_id_foreign` foreign key (`document_id`) references `documents` (`id`) on delete cascade;
alter table `document_views` add constraint `document_views_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `document_views` add unique `document_views_document_id_user_id_unique`(`document_id`, `user_id`);
create table `audit_logs` (
    `id` bigint unsigned not null auto_increment primary key,
    `actor_id` bigint unsigned not null,
    `action` varchar(60) not null,
    `target_type` varchar(40) not null,
    `target_id` bigint unsigned null,
    `detail` json null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `audit_logs` add constraint `audit_logs_actor_id_foreign` foreign key (`actor_id`) references `users` (`id`) on delete restrict;
alter table `audit_logs` add index `audit_logs_target_type_target_id_index`(`target_type`, `target_id`);
create table `notifications` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `type` varchar(50) not null,
    `title` varchar(191) not null,
    `message` varchar(500) not null,
    `data` json null,
    `read_at` timestamp null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `notifications` add constraint `notifications_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `notifications` add index `notifications_user_id_read_at_created_at_index`(`user_id`, `read_at`, `created_at`);
create table `collections` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `name` varchar(150) not null,
    `description` varchar(500) null,
    `visibility` enum('private', 'public') not null default 'private',
    `share_token` char(32) not null,
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `collections` add constraint `collections_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete cascade;
alter table `collections` add index `collections_user_id_visibility_index`(`user_id`, `visibility`);
alter table `collections` add unique `collections_share_token_unique`(`share_token`);
create table `collection_documents` (
    `collection_id` bigint unsigned not null,
    `document_id` bigint unsigned not null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP,
    primary key (`collection_id`,
    `document_id`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `collection_documents` add constraint `collection_documents_collection_id_foreign` foreign key (`collection_id`) references `collections` (`id`) on delete cascade;
alter table `collection_documents` add constraint `collection_documents_document_id_foreign` foreign key (`document_id`) references `documents` (`id`) on delete cascade;
create table `document_requests` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `title` varchar(255) not null,
    `description` text null,
    `reward_points` tinyint unsigned not null,
    `status` enum('open', 'cancelled', 'expired') not null default 'open',
    `expires_at` datetime not null,
    `closed_at` timestamp null,
    `created_at` timestamp null,
    `updated_at` timestamp null
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `document_requests` add constraint `document_requests_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete restrict;
alter table `document_requests` add index `document_requests_status_expires_at_index`(`status`, `expires_at`);
alter table `document_requests` add index `document_requests_user_id_created_at_index`(`user_id`, `created_at`);
create table `request_offers` (
    `id` bigint unsigned not null auto_increment primary key,
    `request_id` bigint unsigned not null,
    `user_id` bigint unsigned not null,
    `file_path` varchar(500) not null,
    `original_name` varchar(255) not null,
    `extension` enum('pdf', 'docx', 'pptx') not null,
    `mime_type` varchar(100) not null,
    `file_size` int unsigned not null,
    `file_hash` char(64) not null,
    `note` varchar(500) null,
    `status` enum('pending', 'accepted', 'rejected') not null default 'pending',
    `reject_reason` varchar(500) null,
    `decided_at` timestamp null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `request_offers` add constraint `request_offers_request_id_foreign` foreign key (`request_id`) references `document_requests` (`id`) on delete cascade;
alter table `request_offers` add constraint `request_offers_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete restrict;
alter table `request_offers` add index `request_offers_request_id_status_index`(`request_id`, `status`);
alter table `request_offers` add index `request_offers_request_id_file_hash_index`(`request_id`, `file_hash`);
alter table `request_offers` add index `request_offers_user_id_index`(`user_id`);
create table `credit_transactions` (
    `id` bigint unsigned not null auto_increment primary key,
    `user_id` bigint unsigned not null,
    `amount` int not null,
    `balance_after` int unsigned not null,
    `type` enum('signup_bonus', 'document_approved', 'unlock_spend', 'unlock_earn', 'helpful_bonus', 'revoke', 'request_reward') not null,
    `reference_type` enum('document', 'unlock', 'request', 'request_offer') null,
    `reference_id` bigint unsigned null,
    `note` varchar(255) null,
    `idempotency_key` varchar(120) not null,
    `created_by` bigint unsigned null,
    `created_at` timestamp not null default CURRENT_TIMESTAMP
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `credit_transactions` add constraint `credit_transactions_user_id_foreign` foreign key (`user_id`) references `users` (`id`) on delete restrict;
alter table `credit_transactions` add constraint `credit_transactions_created_by_foreign` foreign key (`created_by`) references `users` (`id`) on delete set null;
alter table `credit_transactions` add index `credit_transactions_user_id_created_at_index`(`user_id`, `created_at`);
alter table `credit_transactions` add unique `credit_transactions_idempotency_key_unique`(`idempotency_key`);

-- 2026_01_01_000020_create_v_pending_documents_view
CREATE OR REPLACE VIEW v_pending_documents AS
            SELECT d.*, CASE WHEN d.university_id IS NULL THEN 'admin' ELSE 'manager' END AS reviewer_role
            FROM documents d WHERE d.status = 'pending';

-- 2026_12_13_000001_create_request_offer_previews
create table `request_offer_previews` (
    `offer_id` bigint unsigned not null,
    `status` varchar(12) not null,
    `images` longtext null,
    primary key (`offer_id`)
) ENGINE=InnoDB default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `request_offer_previews` add constraint `request_offer_previews_offer_id_foreign` foreign key (`offer_id`) references `request_offers` (`id`) on delete cascade;

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('0001_01_01_000001_create_cache_table', 1),
    ('0001_01_01_000002_create_jobs_table', 1),
    ('2026_01_01_000001_create_docshare_tables', 1),
    ('2026_01_01_000020_create_v_pending_documents_view', 1),
    ('2026_12_13_000001_create_request_offer_previews', 1);
