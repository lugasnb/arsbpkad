<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin User
        User::create([
            'nip' => '198501012010011001',
            'name' => 'Administrator',
            'email' => 'admin@bpkad.go.id',
            'password' => Hash::make('198501012010011001'),
            'role_id' => 1, // admin
            'department_id' => 1,
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        // Create Kepala Bagian
        User::create([
            'nip' => '198502022010012002',
            'name' => 'Budi Santoso',
            'email' => 'kepala.keuangan@bpkad.go.id',
            'password' => Hash::make('198502022010012002'),
            'role_id' => 2, // kepala_bagian
            'department_id' => 1,
            'phone' => '081234567891',
            'is_active' => true,
        ]);

        User::create([
            'nip' => '198503032010013003',
            'name' => 'Siti Aminah',
            'email' => 'kepala.umum@bpkad.go.id',
            'password' => Hash::make('198503032010013003'),
            'role_id' => 2, // kepala_bagian
            'department_id' => 2,
            'phone' => '081234567892',
            'is_active' => true,
        ]);

        // Create Staff
        User::create([
            'nip' => '199001012015011001',
            'name' => 'Andi Wijaya',
            'email' => 'staff.keuangan@bpkad.go.id',
            'password' => Hash::make('199001012015011001'),
            'role_id' => 3, // staff
            'department_id' => 1,
            'phone' => '081234567893',
            'is_active' => true,
        ]);

        User::create([
            'nip' => '199002022015012002',
            'name' => 'Dewi Lestari',
            'email' => 'staff.umum@bpkad.go.id',
            'password' => Hash::make('199002022015012002'),
            'role_id' => 3, // staff
            'department_id' => 2,
            'phone' => '081234567894',
            'is_active' => true,
        ]);
    }
}