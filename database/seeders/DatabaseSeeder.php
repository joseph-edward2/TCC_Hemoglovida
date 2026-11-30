<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        if (! User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call(DoadorDemoSeeder::class);
        $this->call(HemocentroLoginSeeder::class);
        $this->call(HospitalLoginSeeder::class);
        $this->call(DemoDataSeeder::class);
        $this->call(HospitalDemoSeeder::class);
    }
}
