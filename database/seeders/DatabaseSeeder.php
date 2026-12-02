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
        if (\App\Models\Provinsi::count() === 0) {
            $this->call(ProvinsiSeeder::class);
        }

        $this->call([
            DemoUserSeeder::class,
            DemoLmsSeeder::class,
            TriDemoUserSeeder::class,
        ]);
    }
}
