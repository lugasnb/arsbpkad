<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_tracking_histories', function (Blueprint $table) {
            $table->id();
            $table->morphs('trackable'); // polymorphic relation (incoming_mails, outgoing_mails, dispositions)
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('action'); // created, updated, status_changed, disposition_created, etc
            $table->string('status_from')->nullable();
            $table->string('status_to')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // additional data
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_tracking_histories');
    }
};