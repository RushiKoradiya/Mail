<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@mailmind.test'], [
            'name' => 'MailMind Admin',
            'password' => Hash::make('password'),
        ])->forceFill(['is_admin' => true, 'approved_at' => now()])->save();

        $demo = User::updateOrCreate(['email' => 'demo@mailmind.test'], [
            'name' => 'Demo User',
            'password' => Hash::make('password'),
        ]);
        $demo->forceFill(['approved_at' => now()])->save();

        User::updateOrCreate(['email' => 'pending@mailmind.test'], [
            'name' => 'Waiting Person',
            'password' => Hash::make('password'),
        ]);

        $this->call(DemoMailboxSeeder::class, parameters: ['user' => $demo]);
    }
}
