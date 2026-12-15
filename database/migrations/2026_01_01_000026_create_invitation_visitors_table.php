<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->string('visitor_token', 64);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->unsignedInteger('visit_count')->default(1);
            $table->timestamps();

            $table->unique(['invitation_id', 'visitor_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_visitors');
    }
};
