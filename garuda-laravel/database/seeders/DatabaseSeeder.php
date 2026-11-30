<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // dipanggil tiap deploy (migrate --seed), jadi lewati kalau data contoh sudah ada
        // supaya tidak dobel atau gagal karena email user kembar
        if (User::query()->exists()) {
            $this->command?->info('Data contoh sudah ada, seeder dilewati.');

            return;
        }

        $this->call([
            CategorySeeder::class,
            UserSeeder::class,
            ProjectSeeder::class,
            BidSeeder::class,
            RatingSeeder::class,
        ]);
    }
}
