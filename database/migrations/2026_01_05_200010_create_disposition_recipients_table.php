<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disposition_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposition_id')->constrained('dispositions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('action_type', ['to', 'cc'])->default('to'); // to: disposisi utama, cc: tembusan
            $table->enum('status', ['pending', 'read', 'in_progress', 'completed'])->default('pending');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('response')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['disposition_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disposition_recipients');
    }
};