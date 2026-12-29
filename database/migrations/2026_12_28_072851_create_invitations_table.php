<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('custom_domain', 150)->nullable()->unique();
            $table->enum('package_tier', ['essential', 'signature', 'exclusive'])->default('essential');
            $table->string('theme_id', 80)->index();
            $table->json('theme_options')->nullable();
            $table->enum('status', ['preview', 'published', 'archived'])->default('preview');
            $table->boolean('photo_mode')->default(true);
            $table->boolean('guest_lock_enabled')->default(false);
            $table->string('title', 180);
            $table->json('couple_or_host');
            $table->json('media_assets');
            $table->string('client_dashboard_token', 64)->unique();
            $table->text('google_sheet_webhook_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
