<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // O1: reviewer_role = admin nếu chưa có trường (chế độ C), ngược lại manager
        DB::statement("CREATE OR REPLACE VIEW v_pending_documents AS
            SELECT d.*, CASE WHEN d.university_id IS NULL THEN 'admin' ELSE 'manager' END AS reviewer_role
            FROM documents d WHERE d.status = 'pending'");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_pending_documents');
    }
};
