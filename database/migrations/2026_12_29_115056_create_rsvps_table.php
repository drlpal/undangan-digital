<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained('invitation_guests')->nullOnDelete();
            $table->string('guest_name', 80);
            $table->enum('attendance_status', ['hadir', 'tidak_hadir', 'ragu']);
            $table->unsignedTinyInteger('pax_count')->default(0);
            $table->string('session_label', 80)->nullable();
            $table->string('message', 500)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->string('ip_hash', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsvps');
    }
};