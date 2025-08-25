<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@alharamain.com'],
            [
                'name' => 'Admin Alharamain',
                'password' => Hash::make('password'),
            ]
        );
        $admin->assignRole('admin');

        $kasir = User::firstOrCreate(
            ['email' => 'kasir@alharamain.com'],
            [
                'name' => 'Kasir Alharamain',
                'password' => Hash::make('password'),
            ]
        );
        $kasir->assignRole('kasir');

        $member = User::firstOrCreate(
            ['email' => 'member@alharamain.com'],
            [
                'name' => 'Member Alharamain',
                'password' => Hash::make('password'),
            ]
        );
        $member->assignRole('member');
    }
}
