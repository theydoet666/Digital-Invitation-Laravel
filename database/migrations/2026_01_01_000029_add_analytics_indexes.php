<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_views', function (Blueprint $table) {
            $table->index(['invitation_id', 'viewed_at'], 'invitation_views_invitation_viewed_index');
        });

        Schema::table('invitation_visitors', function (Blueprint $table) {
            $table->index(['invitation_id', 'last_seen_at'], 'invitation_visitors_invitation_last_seen_index');
            $table->index('last_seen_at', 'invitation_visitors_last_seen_index');
        });

        Schema::table('invitation_rsvps', function (Blueprint $table) {
            $table->index(['invitation_id', 'submitted_at'], 'invitation_rsvps_invitation_submitted_index');
            $table->index(['invitation_id', 'attendance_status'], 'invitation_rsvps_invitation_attendance_index');
        });

        Schema::table('invitation_comments', function (Blueprint $table) {
            $table->index(['invitation_id', 'created_at'], 'invitation_comments_invitation_created_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['created_at', 'status'], 'orders_created_status_index');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'payments_status_paid_index');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_status_paid_index');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_created_status_index');
        });

        // MySQL dapat memakai composite index sebagai penopang foreign key
        // invitation_id. Pastikan index single-column tersedia sebelum
        // composite index dihapus agar rollback tetap valid.
        if (! Schema::hasIndex('invitation_comments', ['invitation_id'])) {
            Schema::table('invitation_comments', function (Blueprint $table) {
                $table->index('invitation_id', 'invitation_comments_invitation_id_fk_index');
            });
        }

        Schema::table('invitation_comments', function (Blueprint $table) {
            $table->dropIndex('invitation_comments_invitation_created_index');
        });

        if (! Schema::hasIndex('invitation_rsvps', ['invitation_id'])) {
            Schema::table('invitation_rsvps', function (Blueprint $table) {
                $table->index('invitation_id', 'invitation_rsvps_invitation_id_fk_index');
            });
        }

        Schema::table('invitation_rsvps', function (Blueprint $table) {
            $table->dropIndex('invitation_rsvps_invitation_attendance_index');
            $table->dropIndex('invitation_rsvps_invitation_submitted_index');
        });

        Schema::table('invitation_visitors', function (Blueprint $table) {
            $table->dropIndex('invitation_visitors_last_seen_index');
            $table->dropIndex('invitation_visitors_invitation_last_seen_index');
        });

        if (! Schema::hasIndex('invitation_views', ['invitation_id'])) {
            Schema::table('invitation_views', function (Blueprint $table) {
                $table->index('invitation_id', 'invitation_views_invitation_id_fk_index');
            });
        }

        Schema::table('invitation_views', function (Blueprint $table) {
            $table->dropIndex('invitation_views_invitation_viewed_index');
        });
    }
};
