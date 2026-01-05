<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert default mail types
        DB::table('mail_types')->insert([
            ['code' => 'BIASA', 'name' => 'Surat Biasa', 'description' => 'Surat dengan prioritas normal', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PENTING', 'name' => 'Surat Penting', 'description' => 'Surat dengan prioritas tinggi', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'SEGERA', 'name' => 'Surat Segera', 'description' => 'Surat yang harus segera ditindaklanjuti', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'RAHASIA', 'name' => 'Surat Rahasia', 'description' => 'Surat dengan sifat rahasia', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_types');
    }
};