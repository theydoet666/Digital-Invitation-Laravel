<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('invitation_id')->constrained('invitations')->restrictOnDelete();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable()->index();
            $table->string('status', 30)->default('pending')->index();
            $table->decimal('price_snapshot', 15, 2);
            $table->json('features_snapshot');
            $table->boolean('auto_renew')->default(false);
            $table->timestamps();

            $table->index(['invitation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
