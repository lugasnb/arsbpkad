<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outgoing_mails', function (Blueprint $table) {
            $table->id();
            $table->string('mail_number')->unique();
            $table->date('mail_date');
            $table->string('recipient');
            $table->string('recipient_address')->nullable();
            $table->string('subject');
            $table->text('content')->nullable();
            $table->foreignId('mail_type_id')->constrained('mail_types')->onDelete('cascade');
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'sent', 'archived'])->default('draft');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->date('sent_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['mail_number', 'mail_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_mails');
    }
};