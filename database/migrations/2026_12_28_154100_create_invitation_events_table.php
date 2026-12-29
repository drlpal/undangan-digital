<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->cascadeOnDelete();
            $table->string('session_key', 50);
            $table->string('event_name', 120);
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime')->nullable();
            $table->string('timezone', 10);
            $table->string('venue_name', 150);
            $table->text('address');
            $table->text('maps_url');
            $table->tinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_events');
    }
};