<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->text('description')->nullable();
            $table->integer('level')->default(0); // untuk hierarchy approval
            $table->timestamps();
        });

        // Insert default roles
        DB::table('roles')->insert([
            ['name' => 'admin', 'display_name' => 'Administrator', 'description' => 'Full system access', 'level' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'kepala_bagian', 'display_name' => 'Kepala Bagian', 'description' => 'Department head with approval rights', 'level' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'staff', 'display_name' => 'Staff', 'description' => 'Regular staff member', 'level' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};