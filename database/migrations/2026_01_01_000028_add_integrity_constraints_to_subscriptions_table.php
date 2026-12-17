<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('package_name_snapshot')->nullable()->after('package_id');
        });

        DB::statement(
            'UPDATE subscriptions s
             JOIN packages p ON p.id = s.package_id
             SET s.package_name_snapshot = p.name
             WHERE s.package_name_snapshot IS NULL'
        );

        // Generated column + unique index menjamin maksimal satu subscription
        // berstatus active untuk setiap invitation di level database.
        // Beberapa baris non-active (NULL) tetap diizinkan sebagai histori.
        DB::statement(
            "ALTER TABLE subscriptions
             ADD COLUMN active_invitation_id BIGINT UNSIGNED
             GENERATED ALWAYS AS (CASE WHEN status = 'active' THEN invitation_id ELSE NULL END) STORED"
        );

        DB::statement(
            'ALTER TABLE subscriptions
             ADD UNIQUE INDEX subscriptions_one_active_per_invitation_unique (active_invitation_id)'
        );
    }

    public function down(): void
    {
        DB::statement(
            'ALTER TABLE subscriptions
             DROP INDEX subscriptions_one_active_per_invitation_unique'
        );

        DB::statement('ALTER TABLE subscriptions DROP COLUMN active_invitation_id');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('package_name_snapshot');
        });
    }
};
