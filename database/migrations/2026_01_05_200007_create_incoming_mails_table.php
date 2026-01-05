<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_mails', function (Blueprint $table) {
            $table->id();
            $table->string('mail_number')->unique();
            $table->date('mail_date');
            $table->date('received_date');
            $table->string('sender');
            $table->string('sender_address')->nullable();
            $table->string('subject');
            $table->text('content')->nullable();
            $table->foreignId('mail_type_id')->constrained('mail_types')->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->foreignId('received_by')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['received', 'in_process', 'disposition', 'completed', 'archived'])->default('received');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['mail_number', 'mail_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_mails');
    }
};