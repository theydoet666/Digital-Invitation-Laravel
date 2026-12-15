<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->unique()->constrained('invitations')->cascadeOnDelete();
            $table->boolean('show_countdown')->default(true);
            $table->boolean('show_story')->default(true);
            $table->boolean('show_gallery')->default(true);
            $table->boolean('show_rsvp')->default(true);
            $table->boolean('show_comments')->default(true);
            $table->boolean('show_gift')->default(true);
            $table->boolean('show_guest_name')->default(true);
            $table->text('opening_text')->nullable();
            $table->text('closing_text')->nullable();
            $table->json('extra_settings')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_settings');
    }
};
