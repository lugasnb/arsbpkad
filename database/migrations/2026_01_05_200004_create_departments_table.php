<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert sample departments
        DB::table('departments')->insert([
            ['code' => 'KEU', 'name' => 'Keuangan', 'description' => 'Bagian Keuangan', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'UMUM', 'name' => 'Umum', 'description' => 'Bagian Umum', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'KEPEG', 'name' => 'Kepegawaian', 'description' => 'Bagian Kepegawaian', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'PERENC', 'name' => 'Perencanaan', 'description' => 'Bagian Perencanaan', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};